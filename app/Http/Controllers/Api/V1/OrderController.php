<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Requests\Pos\AddOrderItemsRequest;
use App\Http\Requests\Pos\CancelOrderRequest;
use App\Http\Requests\Pos\PayOrderRequest;
use App\Http\Requests\Pos\PreviewOrderRequest;
use App\Http\Requests\Pos\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Pos\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/** Pesanan kasir: buat, bayar, tambah item, selesaikan, batalkan. */
class OrderController extends ApiController
{
    private const RELATIONS = ['items', 'diningTable:id,code', 'customer:id,name', 'cashier:id,name'];

    public function __construct(private readonly OrderService $orders) {}

    #[OA\Get(path: '/orders', summary: 'Daftar pesanan (terbaru dulu)', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TenantHeader'),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['running', 'completed', 'cancelled', 'all'])),
            new OA\Parameter(name: 'date', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'search', in: 'query', description: 'No. invoice / nama pelanggan', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Pesanan + meta halaman')])]
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:running,completed,cancelled,all'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:60'],
        ]);

        $term = mb_strtolower(trim($request->string('search')->value()));

        $orders = Order::query()->with(self::RELATIONS)
            ->when($request->input('status', 'running'), function ($q, string $status) {
                match ($status) {
                    'running' => $q->running(),
                    'completed' => $q->where('status', OrderStatus::Completed),
                    'cancelled' => $q->where('status', OrderStatus::Cancelled),
                    default => null,
                };
            })
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->input('date')))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(invoice_no) LIKE ?', [$like])->orWhereRaw('LOWER(customer_name) LIKE ?', [$like]));
            })
            ->latest('id')
            ->paginate($this->perPage(20));

        return $this->paginated($orders, OrderResource::class);
    }

    #[OA\Post(path: '/orders/preview', summary: 'Hitung total & cek promo tanpa menyimpan', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItemInput')),
            new OA\Property(property: 'promo_code', type: 'string', nullable: true),
        ])),
        responses: [new OA\Response(response: 200, description: '{subtotal, discount, service_charge, tax, total, promo}'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function preview(PreviewOrderRequest $request): JsonResponse
    {
        return $this->ok($this->orders->preview($request->orderItems(), $request->validated('promo_code')));
    }

    #[OA\Post(path: '/orders', summary: 'Buat pesanan (idempoten dengan client_txn_id)', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['items', 'order_type'],
            properties: [
                new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItemInput')),
                new OA\Property(property: 'order_type', type: 'string', enum: ['dine_in', 'take_away', 'delivery']),
                new OA\Property(property: 'dining_table_id', type: 'integer', nullable: true),
                new OA\Property(property: 'customer_id', type: 'integer', nullable: true),
                new OA\Property(property: 'customer_name', type: 'string', nullable: true),
                new OA\Property(property: 'promo_code', type: 'string', nullable: true),
                new OA\Property(property: 'notes', type: 'string', nullable: true),
                new OA\Property(property: 'pay_now', type: 'boolean'),
                new OA\Property(property: 'payment_method', type: 'string', enum: ['cash', 'qris', 'transfer', 'card'], nullable: true),
                new OA\Property(property: 'paid_amount', type: 'integer', nullable: true),
                new OA\Property(property: 'client_txn_id', type: 'string', format: 'uuid', nullable: true),
            ],
        )),
        responses: [new OA\Response(response: 201, description: 'Pesanan'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->payload('mobile'), $request->user());

        return $this->ok(new OrderResource($order->load(self::RELATIONS)), 'Pesanan dibuat.', $order->wasRecentlyCreated ? 201 : 200);
    }

    #[OA\Get(path: '/orders/{order}', summary: 'Detail pesanan', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Pesanan'), new OA\Response(response: 404, ref: '#/components/responses/NotFound')])]
    public function show(Order $order): JsonResponse
    {
        return $this->ok(new OrderResource($order->load(self::RELATIONS)));
    }

    #[OA\Post(path: '/orders/{order}/items', summary: 'Tambah item ke pesanan belum bayar', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: '#/components/schemas/OrderItemInput'))])),
        responses: [new OA\Response(response: 200, description: 'Pesanan'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function addItems(AddOrderItemsRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->addItems($order, $request->orderItems(), $request->user());

        return $this->ok(new OrderResource($order->load(self::RELATIONS)), 'Item ditambahkan.');
    }

    #[OA\Post(path: '/orders/{order}/pay', summary: 'Bayar pesanan', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'payment_method', type: 'string', enum: ['cash', 'qris', 'transfer', 'card']),
            new OA\Property(property: 'paid_amount', type: 'integer', nullable: true, description: 'Wajib untuk tunai, >= total'),
        ])),
        responses: [new OA\Response(response: 200, description: 'Pesanan lunas'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function pay(PayOrderRequest $request, Order $order): JsonResponse
    {
        $paid = $request->validated('paid_amount');
        $order = $this->orders->pay($order, $request->paymentMethod(), $paid !== null ? (int) $paid : null, $request->user());

        return $this->ok(new OrderResource($order->load(self::RELATIONS)), 'Pembayaran diterima.');
    }

    #[OA\Post(path: '/orders/{order}/complete', summary: 'Tandai pesanan selesai', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Pesanan'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function complete(Order $order): JsonResponse
    {
        return $this->ok(new OrderResource($this->orders->complete($order)->load(self::RELATIONS)), 'Pesanan selesai.');
    }

    #[OA\Post(path: '/orders/{order}/cancel', summary: 'Batalkan pesanan (stok & promo dikembalikan)', security: [['sanctum' => []]], tags: ['Pesanan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'reason', type: 'string')])),
        responses: [new OA\Response(response: 200, description: 'Pesanan'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden')])]
    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->cancel($order, $request->validated('reason'), $request->user());

        return $this->ok(new OrderResource($order->load(self::RELATIONS)), 'Pesanan dibatalkan.');
    }
}
