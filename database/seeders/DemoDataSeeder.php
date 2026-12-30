<?php

namespace Database\Seeders;

use App\Enums\ExpenseCategory;
use App\Enums\KitchenStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PromoType;
use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DailySalesTarget;
use App\Models\DiningTable;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pos\OrderService;
use App\Services\Pos\ShiftService;
use App\Services\Pos\StockService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Data contoh untuk toko demo: menu, meja, bahan & resep, pelanggan, promo,
 * serta riwayat transaksi 14 hari terakhir agar dashboard dan laporan terisi.
 *
 * Hanya dijalankan di luar production, atau bila SEED_DEMO=true.
 * Transaksi dibuat lewat OrderService yang sama dengan kasir sungguhan,
 * jadi stok, nomor antrean, dan shift ikut konsisten.
 */
class DemoDataSeeder extends Seeder
{
    private const HISTORY_DAYS = 14;

    public function __construct(
        private readonly TenantContext $context,
        private readonly OrderService $orders,
        private readonly ShiftService $shifts,
        private readonly StockService $stock,
    ) {}

    public function run(): void
    {
        $tenant = Tenant::where('code', RoleAccountSeeder::TENANT_CODE)->firstOrFail();

        if (Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
            $this->command?->warn('Data demo sudah ada, dilewati.');

            return;
        }

        mt_srand(20261230);
        $this->context->set($tenant);

        $owner = User::where('email', RoleAccountSeeder::ACCOUNTS['owner']['email'])->firstOrFail();
        $cashier = User::where('email', RoleAccountSeeder::ACCOUNTS['kasir']['email'])->firstOrFail();

        Auth::setUser($owner);
        $ingredients = $this->seedIngredients($owner);
        $products = $this->seedCatalog($ingredients);
        $this->seedTables();
        $customers = $this->seedCustomers();
        $this->seedPromo();

        Auth::setUser($cashier);
        $this->seedHistory($cashier, $products, $customers);

        Carbon::setTestNow();
        Auth::forgetUser();
        $this->context->forget();

        $this->command?->info('Data demo Kedai Senja dibuat: ' . Order::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count() . ' pesanan.');
    }

    /** @return array<string, Ingredient> */
    private function seedIngredients(User $owner): array
    {
        $rows = [
            // name => [unit, stock awal, min, harga per unit]
            'Biji kopi' => ['gram', 6000, 1000, 220],
            'Susu segar' => ['ml', 30000, 5000, 22],
            'Gula aren cair' => ['ml', 6000, 1000, 40],
            'Bubuk cokelat' => ['gram', 3000, 500, 120],
            'Teh melati' => ['gram', 2000, 300, 90],
            'Matcha' => ['gram', 1500, 300, 450],
            'Croissant beku' => ['pcs', 120, 20, 7500],
            'Roti tawar' => ['lembar', 200, 40, 900],
            'Beras' => ['gram', 25000, 5000, 14],
            'Telur' => ['butir', 240, 30, 2000],
            'Ayam fillet' => ['gram', 12000, 2000, 65],
            'Kentang beku' => ['gram', 15000, 3000, 35],
        ];

        $result = [];

        foreach ($rows as $name => [$unit, $stock, $min, $cost]) {
            $ingredient = Ingredient::create([
                'name' => $name,
                'unit' => $unit,
                'stock' => 0,
                'min_stock' => $min,
                'cost_per_unit' => $cost,
                'is_active' => true,
            ]);

            $this->stock->record($ingredient, StockMovementType::Purchase, $stock, $cost, $owner, 'Stok awal');
            $result[$name] = $ingredient->refresh();
        }

        return $result;
    }

    /**
     * @param  array<string, Ingredient>  $ing
     * @return list<Product>
     */
    private function seedCatalog(array $ing): array
    {
        $catalog = [
            'Kopi' => [
                ['Kopi susu gula aren', 22000, ['Biji kopi' => 18, 'Susu segar' => 120, 'Gula aren cair' => 25], true],
                ['Americano', 20000, ['Biji kopi' => 18], true],
                ['Cappuccino', 26000, ['Biji kopi' => 18, 'Susu segar' => 150], true],
                ['Caffe latte', 27000, ['Biji kopi' => 18, 'Susu segar' => 180], true],
                ['Kopi tubruk', 15000, ['Biji kopi' => 15], false],
            ],
            'Non-kopi' => [
                ['Cokelat panas', 24000, ['Bubuk cokelat' => 30, 'Susu segar' => 180], false],
                ['Matcha latte', 28000, ['Matcha' => 6, 'Susu segar' => 180], false],
                ['Es teh melati', 12000, ['Teh melati' => 5, 'Gula aren cair' => 15], false],
            ],
            'Makanan' => [
                ['Nasi goreng kampung', 32000, ['Beras' => 180, 'Telur' => 1], false],
                ['Nasi ayam sambal matah', 35000, ['Beras' => 180, 'Ayam fillet' => 120], false],
                ['Roti bakar keju', 22000, ['Roti tawar' => 2], false],
            ],
            'Camilan' => [
                ['Croissant mentega', 28000, ['Croissant beku' => 1], false],
                ['Kentang goreng', 20000, ['Kentang beku' => 150], false],
                ['Pisang goreng madu', 18000, [], false],
            ],
        ];

        $products = [];
        $sort = 0;

        foreach ($catalog as $categoryName => $items) {
            $category = Category::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
                'sort_order' => ++$sort,
                'is_active' => true,
            ]);

            foreach ($items as $i => [$name, $price, $recipe, $coffeeAddons]) {
                $product = Product::create([
                    'category_id' => $category->id,
                    'sku' => Str::upper(Str::substr(Str::slug($categoryName, ''), 0, 3)) . '-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'price' => $price,
                    'cost_price' => 0,
                    'is_available' => true,
                    'track_stock' => false,
                    'stock' => 0,
                    'sort_order' => $i + 1,
                ]);

                $pivot = [];
                foreach ($recipe as $ingredientName => $qty) {
                    $pivot[$ing[$ingredientName]->id] = ['quantity' => $qty];
                }
                $product->ingredients()->sync($pivot);

                if ($coffeeAddons) {
                    $product->addons()->createMany([
                        ['name' => 'Extra shot', 'price' => 6000, 'is_active' => true, 'sort_order' => 1],
                        ['name' => 'Ganti susu oat', 'price' => 8000, 'is_active' => true, 'sort_order' => 2],
                        ['name' => 'Kurangi gula', 'price' => 0, 'is_active' => true, 'sort_order' => 3],
                    ]);
                }

                $products[] = $product;
            }
        }

        // Produk dengan stok unit sendiri (tanpa resep bahan).
        $products[] = Product::create([
            'category_id' => $category->id,
            'sku' => 'CAM-010',
            'name' => 'Air mineral',
            'price' => 8000,
            'cost_price' => 3000,
            'is_available' => true,
            'track_stock' => true,
            'stock' => 300,
            'sort_order' => 10,
        ]);

        return $products;
    }

    private function seedTables(): void
    {
        foreach (range(1, 8) as $n) {
            DiningTable::create([
                'code' => 'M' . str_pad((string) $n, 2, '0', STR_PAD_LEFT),
                'area' => $n <= 5 ? 'Dalam' : 'Teras',
                'capacity' => $n <= 5 ? 4 : 2,
                'is_active' => true,
            ]);
        }
    }

    /** @return list<Customer> */
    private function seedCustomers(): array
    {
        $names = ['Nadia Putri', 'Bagas Wicaksono', 'Ayu Lestari', 'Fajar Nugroho', 'Citra Ananda', 'Yoga Permana'];

        return array_map(fn (string $name, int $i) => Customer::create([
            'name' => $name,
            'phone' => '08571000' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
            'total_orders' => 0,
            'total_spent' => 0,
        ]), $names, array_keys($names));
    }

    private function seedPromo(): void
    {
        Promo::create([
            'name' => 'Hemat 10% akhir pekan',
            'code' => 'HEMAT10',
            'type' => PromoType::Percent,
            'value' => 10,
            'min_subtotal' => 50000,
            'max_discount' => 20000,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addMonths(3),
            'usage_limit' => null,
            'used_count' => 0,
            'is_active' => true,
        ]);
    }

    /**
     * Riwayat penjualan: satu shift per hari, 12–24 pesanan per hari.
     *
     * @param  list<Product>  $products
     * @param  list<Customer>  $customers
     */
    private function seedHistory(User $cashier, array $products, array $customers): void
    {
        $tenantId = $this->context->id();
        $methods = [PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Qris, PaymentMethod::Qris, PaymentMethod::Transfer, PaymentMethod::Card];
        $types = [OrderType::DineIn, OrderType::DineIn, OrderType::TakeAway, OrderType::TakeAway, OrderType::Delivery];
        $tableIds = DiningTable::pluck('id')->all();

        // Tanggal dasar diambil sekali; now() berubah karena setTestNow di dalam loop.
        $today = Carbon::today();

        for ($daysAgo = self::HISTORY_DAYS - 1; $daysAgo >= 0; $daysAgo--) {
            $day = $today->copy()->subDays($daysAgo);
            $isToday = $daysAgo === 0;
            $isWeekend = $day->isWeekend();

            DailySalesTarget::updateOrCreate(
                ['tenant_id' => $tenantId, 'date' => $day->toDateString()],
                ['target_amount' => $isWeekend ? 2_000_000 : 1_200_000]
            );

            Carbon::setTestNow($day->copy()->setTime(8, 0));
            $shift = $this->shifts->open($cashier, 300_000, 'Shift pagi');

            $count = $isToday ? 6 : mt_rand($isWeekend ? 18 : 12, $isWeekend ? 26 : 20);
            $minute = 8 * 60 + 15;

            for ($n = 0; $n < $count; $n++) {
                $minute += mt_rand(10, 38);
                Carbon::setTestNow($day->copy()->addMinutes(min($minute, 21 * 60 + 30)));

                $type = $types[array_rand($types)];
                $customer = mt_rand(1, 4) === 1 ? $customers[array_rand($customers)] : null;
                $items = $this->randomItems($products);
                $usePromo = $isWeekend && mt_rand(1, 4) === 1 && $this->orders->preview($items, null)['subtotal'] >= 50_000;
                $method = $methods[array_rand($methods)];
                $leaveOpen = $isToday && $n >= $count - 2;

                $order = $this->orders->create([
                    'items' => $items,
                    'order_type' => $type->value,
                    'dining_table_id' => $type === OrderType::DineIn && $tableIds !== [] ? $tableIds[array_rand($tableIds)] : null,
                    'customer_id' => $customer?->id,
                    'customer_name' => $customer?->name ?? (mt_rand(0, 1) ? null : $this->guestName()),
                    'promo_code' => $usePromo ? 'HEMAT10' : null,
                    'pay_now' => ! $leaveOpen,
                    'payment_method' => $method->value,
                    'paid_amount' => null,
                    'source' => mt_rand(1, 3) === 1 ? 'mobile' : 'web',
                ], $cashier);

                if ($leaveOpen) {
                    continue; // Pesanan hari ini yang masih di dapur.
                }

                $this->orders->setOrderKitchenStatus($order, KitchenStatus::Served);
                $this->orders->complete($order->refresh());
            }

            if (mt_rand(1, 3) === 1) {
                Expense::create([
                    'shift_id' => $shift->id,
                    'user_id' => $cashier->id,
                    'category' => ExpenseCategory::Supplies,
                    'description' => 'Beli es batu dan gelas plastik',
                    'amount' => mt_rand(3, 9) * 10_000,
                    'from_cash_drawer' => true,
                    'spent_at' => now(),
                ]);
            }

            if (! $isToday) {
                Carbon::setTestNow($day->copy()->setTime(22, 0));
                $expected = $this->shifts->summary($shift)['expected_cash'];
                $this->shifts->close($shift, $expected - (mt_rand(0, 4) === 0 ? 5_000 : 0), 'Tutup shift');
            }
        }
    }

    /**
     * @param  list<Product>  $products
     * @return list<array{product_id:int, quantity:int, addon_ids:list<int>}>
     */
    private function randomItems(array $products): array
    {
        $picked = (array) array_rand($products, mt_rand(1, 3));
        $items = [];

        foreach ($picked as $index) {
            $product = $products[$index];
            $addonIds = [];

            if (mt_rand(1, 4) === 1) {
                $addonId = $product->addons()->inRandomOrder()->value('id');
                $addonIds = $addonId ? [$addonId] : [];
            }

            $items[] = [
                'product_id' => $product->id,
                'quantity' => mt_rand(1, 10) > 8 ? 2 : 1,
                'addon_ids' => $addonIds,
            ];
        }

        return $items;
    }

    private function guestName(): string
    {
        $names = ['Rani', 'Tio', 'Mbak Laras', 'Pak Hendra', 'Kevin', 'Salsa', 'Dewi', 'Arif'];

        return $names[array_rand($names)];
    }
}
