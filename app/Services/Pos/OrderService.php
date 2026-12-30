<?php

namespace App\Services\Pos;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Shift;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur pesanan kasir: buat, tambah item, bayar, selesaikan, batalkan.
 *
 * Semua perhitungan harga dilakukan di server dari data produk, bukan dari
 * angka yang dikirim browser/aplikasi, sehingga harga tidak bisa dimanipulasi.
 */
class OrderService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly SequenceService $sequence,
        private readonly TenantContext $context,
    ) {}

    /**
     * Buat pesanan baru.
     *
     * Bila `client_txn_id` sudah pernah dipakai, pesanan lama dikembalikan
     * (aman untuk sinkron ulang transaksi offline dari aplikasi mobile).
     *
     * @param  array{
     *     items: list<array{product_id:int, quantity:int, addon_ids?:list<int>|null, notes?:string|null}>,
     *     order_type?: string|null,
     *     customer_name?: string|null,
     *     customer_id?: int|null,
     *     dining_table_id?: int|null,
     *     promo_code?: string|null,
     *     notes?: string|null,
     *     pay_now?: bool|null,
     *     payment_method?: string|null,
     *     paid_amount?: int|null,
     *     client_txn_id?: string|null,
     *     source?: string|null
     * }  $data
     *
     * @throws ValidationException
     */
    public function create(array $data, User $user): Order
    {
        $tenant = $this->context->require();
        $clientTxnId = $data['client_txn_id'] ?? null;

        if ($clientTxnId && ($existing = Order::where('client_txn_id', $clientTxnId)->first())) {
            return $existing->load('items');
        }

        try {
            return DB::transaction(fn () => $this->createInTransaction($tenant, $data, $user));
        } catch (UniqueConstraintViolationException $e) {
            // Dua sinkronisasi bersamaan dengan client_txn_id yang sama.
            if ($clientTxnId && ($existing = Order::where('client_txn_id', $clientTxnId)->first())) {
                return $existing->load('items');
            }

            throw $e;
        }
    }

    /**
     * Tambah item ke pesanan yang belum dibayar (pola "bayar di belakang").
     *
     * @param  list<array{product_id:int, quantity:int, addon_ids?:list<int>|null, notes?:string|null}>  $items
     *
     * @throws ValidationException
     */
    public function addItems(Order $order, array $items, User $user): Order
    {
        if ($order->isPaid() || ! $order->isOpen()) {
            throw ValidationException::withMessages(['order' => 'Item hanya bisa ditambahkan ke pesanan yang belum dibayar.']);
        }

        return DB::transaction(function () use ($order, $items, $user) {
            $lines = $this->buildLines($items);
            $this->storeItems($order, $lines);
            $this->stock->deductForOrder($order, $lines);

            if ($order->status === OrderStatus::Ready) {
                $order->status = OrderStatus::Preparing;
            }

            $this->recalculate($order);

            ActivityRecorder::log('pesanan', "Menambah item ke pesanan {$order->invoice_no}", ['by' => $user->id]);

            return $order->load('items');
        });
    }

    /**
     * Terima pembayaran pesanan.
     *
     * @throws ValidationException
     */
    public function pay(Order $order, PaymentMethod $method, ?int $paidAmount, User $user): Order
    {
        if ($order->isPaid()) {
            throw ValidationException::withMessages(['order' => 'Pesanan ini sudah lunas.']);
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['order' => 'Pesanan yang dibatalkan tidak bisa dibayar.']);
        }

        return DB::transaction(function () use ($order, $method, $paidAmount, $user) {
            $this->applyPayment($order, $method, $paidAmount, $user);
            $order->save();

            ActivityRecorder::log('pesanan', "Pembayaran {$order->invoice_no} ({$method->label()})", ['total' => $order->total]);

            return $order->load('items');
        });
    }

    /**
     * Tandai pesanan selesai (sudah diterima pelanggan).
     *
     * @throws ValidationException
     */
    public function complete(Order $order): Order
    {
        if (! $order->isPaid()) {
            throw ValidationException::withMessages(['order' => 'Pesanan belum dibayar. Terima pembayaran dulu sebelum menyelesaikan.']);
        }

        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['order' => 'Pesanan sudah dibatalkan.']);
        }

        DB::transaction(function () use ($order) {
            $order->forceFill(['status' => OrderStatus::Completed, 'completed_at' => now()])->save();
            $order->items()->update(['kitchen_status' => KitchenStatus::Served]);
        });

        return $order->load('items');
    }

    /**
     * Batalkan pesanan. Pesanan yang sudah lunas menjadi "void" dan
     * tidak lagi dihitung sebagai omzet. Stok dikembalikan.
     *
     * @throws ValidationException
     */
    public function cancel(Order $order, string $reason, User $user): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['order' => 'Pesanan sudah dibatalkan sebelumnya.']);
        }

        DB::transaction(function () use ($order, $reason, $user) {
            $wasPaid = $order->isPaid();

            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'payment_status' => $wasPaid ? PaymentStatus::Void : PaymentStatus::Unpaid,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ])->save();

            $this->stock->restoreForOrder($order);

            if ($order->promo_id) {
                Promo::whereKey($order->promo_id)->where('used_count', '>', 0)->decrement('used_count');
            }

            if ($wasPaid && $order->customer_id) {
                Customer::whereKey($order->customer_id)->where('total_orders', '>', 0)->update([
                    'total_orders' => DB::raw('total_orders - 1'),
                    // CASE, bukan GREATEST(), agar jalan di pgsql, mysql, dan sqlite (test).
                    'total_spent' => DB::raw('CASE WHEN total_spent > ' . (int) $order->total . ' THEN total_spent - ' . (int) $order->total . ' ELSE 0 END'),
                ]);
            }

            ActivityRecorder::log('pesanan', "Membatalkan pesanan {$order->invoice_no}", ['reason' => $reason, 'by' => $user->id, 'void' => $wasPaid]);
        });

        return $order->load('items');
    }

    /**
     * Ubah status satu item di layar dapur, lalu sesuaikan status pesanan.
     */
    public function setKitchenStatus(OrderItem $item, KitchenStatus $status): Order
    {
        $item->update(['kitchen_status' => $status]);

        $order = $item->order()->with('items')->firstOrFail();

        if (! $order->isOpen()) {
            return $order;
        }

        $statuses = $order->items->map(fn (OrderItem $i) => $i->kitchen_status);

        $order->status = match (true) {
            $statuses->every(fn (KitchenStatus $s) => in_array($s, [KitchenStatus::Ready, KitchenStatus::Served], true)) => OrderStatus::Ready,
            $statuses->contains(fn (KitchenStatus $s) => $s !== KitchenStatus::Queued) => OrderStatus::Preparing,
            default => OrderStatus::Pending,
        };
        $order->save();

        return $order;
    }

    /** Ubah status seluruh item pesanan sekaligus (tombol cepat di layar dapur). */
    public function setOrderKitchenStatus(Order $order, KitchenStatus $status): Order
    {
        $order->items()->update(['kitchen_status' => $status]);

        if ($order->isOpen()) {
            $order->status = match ($status) {
                KitchenStatus::Queued => OrderStatus::Pending,
                KitchenStatus::Cooking => OrderStatus::Preparing,
                KitchenStatus::Ready, KitchenStatus::Served => OrderStatus::Ready,
            };
            $order->save();
        }

        return $order->load('items');
    }

    /**
     * Hitung pratinjau total tanpa menyimpan (dipakai kasir & API untuk cek promo).
     *
     * @param  list<array{product_id:int, quantity:int, addon_ids?:list<int>|null}>  $items
     * @return array{subtotal:int, discount:int, service_charge:int, tax:int, total:int, promo: array{id:int,name:string}|null}
     *
     * @throws ValidationException
     */
    public function preview(array $items, ?string $promoCode): array
    {
        $tenant = $this->context->require();
        $lines = $this->buildLines($items, lock: false);
        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $promo = $this->resolvePromo($promoCode, $subtotal, lock: false);
        $totals = $this->totals($tenant, $subtotal, $promo?->discountFor($subtotal) ?? 0);

        return $totals + ['promo' => $promo ? ['id' => $promo->id, 'name' => $promo->name] : null];
    }

    // ------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $data
     */
    private function createInTransaction(Tenant $tenant, array $data, User $user): Order
    {
        $lines = $this->buildLines($data['items']);
        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $promo = $this->resolvePromo($data['promo_code'] ?? null, $subtotal, lock: true);
        $discount = $promo?->discountFor($subtotal) ?? 0;
        $totals = $this->totals($tenant, $subtotal, $discount);

        $queue = $this->sequence->next($tenant->id);
        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $orderType = OrderType::tryFrom((string) ($data['order_type'] ?? '')) ?? OrderType::DineIn;

        $order = Order::create([
            'tenant_id' => $tenant->id,
            'shift_id' => $this->currentShift($user)?->id,
            'user_id' => $user->id,
            'customer_id' => $customer?->id,
            'dining_table_id' => $orderType === OrderType::DineIn ? ($data['dining_table_id'] ?? null) : null,
            'promo_id' => $promo?->id,
            'invoice_no' => sprintf('INV-%s-%04d', now()->format('ymd'), $queue),
            'queue_number' => $queue,
            'customer_name' => $data['customer_name'] ?? $customer?->name,
            'order_type' => $orderType,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => $totals['subtotal'],
            'discount' => $totals['discount'],
            'service_charge' => $totals['service_charge'],
            'tax' => $totals['tax'],
            'total' => $totals['total'],
            'notes' => $data['notes'] ?? null,
            'source' => $data['source'] ?? 'web',
            'client_txn_id' => $data['client_txn_id'] ?? null,
        ]);

        $this->storeItems($order, $lines);
        $this->stock->deductForOrder($order, $lines);

        if ($promo) {
            $promo->increment('used_count');
        }

        if (! empty($data['pay_now'])) {
            $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? '')) ?? PaymentMethod::Cash;
            $this->applyPayment($order, $method, isset($data['paid_amount']) ? (int) $data['paid_amount'] : null, $user);
            $order->save();
        }

        ActivityRecorder::log('pesanan', "Membuat pesanan {$order->invoice_no}", ['total' => $order->total, 'items' => count($lines)]);

        return $order->load('items');
    }

    /**
     * Ubah input item menjadi baris harga yang tervalidasi.
     *
     * @param  list<array{product_id:int, quantity:int, addon_ids?:list<int>|null, notes?:string|null}>  $items
     * @return list<array{product: Product, quantity: int, addons: list<array{id:int,name:string,price:int}>, addons_total: int, subtotal: int, notes: ?string}>
     *
     * @throws ValidationException
     */
    private function buildLines(array $items, bool $lock = true): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
        }

        $ids = array_unique(array_map(fn ($i) => (int) $i['product_id'], $items));
        $query = Product::query()->whereKey($ids)->with(['addons' => fn ($q) => $q->where('is_active', true), 'ingredients']);

        if ($lock) {
            $query->lockForUpdate();
        }

        $products = $query->get()->keyBy('id');
        $needed = [];
        $lines = [];

        foreach ($items as $index => $item) {
            $product = $products->get((int) $item['product_id']);
            $qty = max(1, (int) $item['quantity']);

            if ($product === null) {
                throw ValidationException::withMessages(["items.$index.product_id" => 'Produk tidak ditemukan atau sudah dihapus.']);
            }

            $needed[$product->id] = ($needed[$product->id] ?? 0) + $qty;

            if (! $product->isSellable($needed[$product->id])) {
                $reason = $product->is_available ? "stok tersisa {$product->stock}" : 'sedang tidak tersedia';
                throw ValidationException::withMessages(["items.$index.product_id" => "{$product->name} {$reason}."]);
            }

            $addonIds = array_map('intval', (array) ($item['addon_ids'] ?? []));
            $addons = $product->addons->whereIn('id', $addonIds)->values();

            if ($addons->count() !== count(array_unique($addonIds))) {
                throw ValidationException::withMessages(["items.$index.addon_ids" => "Add-on untuk {$product->name} tidak valid."]);
            }

            $addonsTotal = (int) $addons->sum('price');

            $lines[] = [
                'product' => $product,
                'quantity' => $qty,
                'addons' => $addons->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => $a->price])->all(),
                'addons_total' => $addonsTotal,
                'subtotal' => ($product->price + $addonsTotal) * $qty,
                'notes' => isset($item['notes']) ? mb_substr((string) $item['notes'], 0, 255) : null,
            ];
        }

        return $lines;
    }

    /**
     * @param  list<array{product: Product, quantity: int, addons: list<array{id:int,name:string,price:int}>, addons_total: int, subtotal: int, notes: ?string}>  $lines
     */
    private function storeItems(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            $order->items()->create([
                'product_id' => $line['product']->id,
                'product_name' => $line['product']->name,
                'unit_price' => $line['product']->price,
                'quantity' => $line['quantity'],
                'addons' => $line['addons'],
                'addons_total' => $line['addons_total'],
                'unit_cost' => $line['product']->unitCost(),
                'subtotal' => $line['subtotal'],
                'notes' => $line['notes'],
                'kitchen_status' => KitchenStatus::Queued,
            ]);
        }
    }

    /** @throws ValidationException */
    private function resolvePromo(?string $code, int $subtotal, bool $lock): ?Promo
    {
        $code = trim((string) $code);

        if ($code === '') {
            return null;
        }

        $query = Promo::query()->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)]);

        if ($lock) {
            $query->lockForUpdate();
        }

        $promo = $query->first();

        if ($promo === null || ! $promo->isRunning()) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo tidak ditemukan atau sudah tidak berlaku.']);
        }

        if ($subtotal < $promo->min_subtotal) {
            throw ValidationException::withMessages(['promo_code' => 'Promo berlaku untuk belanja minimal Rp' . number_format($promo->min_subtotal, 0, ',', '.') . '.']);
        }

        return $promo;
    }

    /**
     * Pajak dihitung setelah diskon dan biaya layanan.
     *
     * @return array{subtotal:int, discount:int, service_charge:int, tax:int, total:int}
     */
    private function totals(Tenant $tenant, int $subtotal, int $discount): array
    {
        $base = max(0, $subtotal - $discount);
        $service = (int) round($base * $tenant->service_percent / 100);
        $tax = (int) round(($base + $service) * $tenant->tax_percent / 100);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'service_charge' => $service,
            'tax' => $tax,
            'total' => $base + $service + $tax,
        ];
    }

    /** Hitung ulang total setelah item berubah (promo tetap dipakai bila masih memenuhi syarat). */
    private function recalculate(Order $order): void
    {
        $tenant = $this->context->require();
        $subtotal = (int) $order->items()->sum('subtotal');
        $discount = $order->promo_id ? (Promo::find($order->promo_id)?->discountFor($subtotal) ?? 0) : 0;
        $order->forceFill($this->totals($tenant, $subtotal, $discount))->save();
    }

    /** @throws ValidationException */
    private function applyPayment(Order $order, PaymentMethod $method, ?int $paidAmount, User $user): void
    {
        if ($method === PaymentMethod::Cash) {
            $paid = $paidAmount ?? $order->total;

            if ($paid < $order->total) {
                throw ValidationException::withMessages(['paid_amount' => 'Uang yang diterima kurang dari total Rp' . number_format($order->total, 0, ',', '.') . '.']);
            }
        } else {
            $paid = $order->total;
        }

        // Uang masuk ke laci shift yang sedang dipegang penerima pembayaran.
        $shift = $this->currentShift($user);

        $order->forceFill([
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => $method,
            'paid_amount' => $paid,
            'change_amount' => $paid - $order->total,
            'paid_at' => now(),
            'shift_id' => $shift?->id ?? $order->shift_id,
        ]);

        if ($order->customer_id) {
            Customer::whereKey($order->customer_id)->update([
                'total_orders' => DB::raw('total_orders + 1'),
                'total_spent' => DB::raw('total_spent + ' . (int) $order->total),
                'last_order_at' => now(),
            ]);
        }
    }

    private function currentShift(User $user): ?Shift
    {
        return Shift::open()->where('user_id', $user->id)->latest('opened_at')->first()
            ?? Shift::open()->latest('opened_at')->first();
    }
}
