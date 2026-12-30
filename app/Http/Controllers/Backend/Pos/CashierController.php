<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\AddOrderItemsRequest;
use App\Http\Requests\Pos\CancelOrderRequest;
use App\Http\Requests\Pos\PayOrderRequest;
use App\Http\Requests\Pos\PreviewOrderRequest;
use App\Http\Requests\Pos\StoreOrderRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ShiftResource;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Services\Pos\OrderService;
use App\Services\Pos\ShiftService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Layar kasir satu halaman: katalog, keranjang, pembayaran, pesanan berjalan.
 * Semua aksi tulis memakai OrderService yang sama dengan API mobile.
 */
class CashierController extends Controller
{
    private const RELATIONS = ['items', 'diningTable:id,code', 'customer:id,name', 'cashier:id,name'];

    public function __construct(
        private readonly OrderService $orders,
        private readonly ShiftService $shifts,
        private readonly TenantContext $context,
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->context->require();
        $user = $request->user();
        $shift = $this->shifts->current($user);

        return view('backend.pos.cashier.index', [
            'tenant' => $tenant,
            'catalog' => $this->catalogPayload(),
            'tables' => $tenant->use_tables && $tenant->hasModule('tables')
                ? DiningTable::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'area'])
                : collect(),
            'shift' => $shift ? (new ShiftResource($shift))->resolve() : null,
            'needsShift' => $shift === null && $user->can('shift.operate') && ! $user->isSuperadmin(),
            'orderTypes' => OrderType::options(),
            'paymentMethods' => PaymentMethod::options(),
            'canVoid' => $user->can('order.void'),
            'canPay' => $user->can('order.pay'),
            'promoEnabled' => $tenant->hasModule('promo'),
            'customersEnabled' => $tenant->hasModule('customers'),
        ]);
    }

    /** Katalog terbaru (dipanggil ulang tiap beberapa menit / setelah produk habis). */
    public function catalog(): JsonResponse
    {
        return response()->json(['status' => 'success', 'data' => $this->catalogPayload()]);
    }

    /** Pesanan yang belum selesai (belum bayar atau belum diserahkan). */
    public function running(): JsonResponse
    {
        $orders = Order::query()->with(self::RELATIONS)->running()->latest('id')->limit(50)->get();

        return response()->json(['status' => 'success', 'data' => OrderResource::collection($orders)->resolve()]);
    }

    /** Pencarian pelanggan untuk Select2 (format {results, pagination}). */
    public function customers(Request $request): JsonResponse
    {
        $term = mb_strtolower(trim($request->string('q')->limit(60, '')->value()));

        $customers = Customer::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('phone', 'like', $like));
            })
            ->orderByDesc('last_order_at')->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone']);

        return response()->json([
            'results' => $customers->map(fn (Customer $c) => [
                'id' => $c->id,
                'text' => $c->name . ($c->phone ? " · {$c->phone}" : ''),
                'name' => $c->name,
            ]),
            'pagination' => ['more' => false],
        ]);
    }

    public function preview(PreviewOrderRequest $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->orders->preview($request->orderItems(), $request->validated('promo_code')),
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->payload('web'), $request->user());

        return $this->orderResponse($order, $order->isPaid() ? 'Pembayaran diterima.' : 'Pesanan disimpan, belum dibayar.');
    }

    public function addItems(AddOrderItemsRequest $request, Order $order): JsonResponse
    {
        return $this->orderResponse($this->orders->addItems($order, $request->orderItems(), $request->user()), 'Item ditambahkan ke pesanan.');
    }

    public function pay(PayOrderRequest $request, Order $order): JsonResponse
    {
        $paid = $request->validated('paid_amount');

        return $this->orderResponse(
            $this->orders->pay($order, $request->paymentMethod(), $paid !== null ? (int) $paid : null, $request->user()),
            'Pembayaran diterima.',
        );
    }

    public function complete(Order $order): JsonResponse
    {
        return $this->orderResponse($this->orders->complete($order), 'Pesanan selesai.');
    }

    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        return $this->orderResponse($this->orders->cancel($order, $request->validated('reason'), $request->user()), 'Pesanan dibatalkan.');
    }

    private function orderResponse(Order $order, string $message): JsonResponse
    {
        $order->load(self::RELATIONS);

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => (new OrderResource($order))->resolve(),
            'receipt_url' => route('pos.orders.receipt', $order),
        ]);
    }

    /** @return array{categories: array<int, mixed>, products: array<int, mixed>} */
    private function catalogPayload(): array
    {
        $categories = Category::query()->where('is_active', true)->ordered()
            ->withCount(['products' => fn ($q) => $q->where('is_available', true)])
            ->get();

        $products = Product::query()
            ->with(['category:id,name', 'addons' => fn ($q) => $q->orderBy('sort_order')])
            ->where(fn ($q) => $q->whereIn('category_id', $categories->pluck('id'))->orWhereNull('category_id'))
            ->orderBy('sort_order')->orderBy('name')
            ->limit(1000)
            ->get();

        return [
            'categories' => CategoryResource::collection($categories)->resolve(),
            'products' => ProductResource::collection($products)->resolve(),
        ];
    }
}
