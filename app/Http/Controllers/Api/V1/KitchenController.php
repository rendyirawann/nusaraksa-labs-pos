<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Http\Requests\Pos\KitchenStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Pos\OrderService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/** Layar dapur: daftar pesanan aktif & ubah status masak. */
class KitchenController extends ApiController
{
    public function __construct(private readonly OrderService $orders) {}

    #[OA\Get(path: '/kitchen/orders', summary: 'Pesanan aktif untuk dapur (terlama dulu)', security: [['sanctum' => []]], tags: ['Dapur'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        responses: [new OA\Response(response: 200, description: '[Order]')])]
    public function index(): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'diningTable:id,code'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::Ready])
            ->oldest('id')
            ->limit(60)
            ->get();

        return $this->ok(OrderResource::collection($orders));
    }

    #[OA\Patch(path: '/kitchen/items/{item}', summary: 'Ubah status satu item', security: [['sanctum' => []]], tags: ['Dapur'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'item', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', enum: ['queued', 'cooking', 'ready', 'served'])])),
        responses: [new OA\Response(response: 200, description: 'Pesanan')])]
    public function updateItem(KitchenStatusRequest $request, int $item): JsonResponse
    {
        // whereHas memakai TenantScope milik Order, jadi item toko lain tidak bisa disentuh.
        $orderItem = OrderItem::query()->whereHas('order')->findOrFail($item);
        $order = $this->orders->setKitchenStatus($orderItem, $request->kitchenStatus());

        return $this->ok(new OrderResource($order->load(['items', 'diningTable:id,code'])), 'Status diperbarui.');
    }

    #[OA\Patch(path: '/kitchen/orders/{order}', summary: 'Ubah status semua item pesanan', security: [['sanctum' => []]], tags: ['Dapur'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'order', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', enum: ['queued', 'cooking', 'ready', 'served'])])),
        responses: [new OA\Response(response: 200, description: 'Pesanan')])]
    public function updateOrder(KitchenStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->setOrderKitchenStatus($order, $request->kitchenStatus());

        return $this->ok(new OrderResource($order->load(['items', 'diningTable:id,code'])), 'Status diperbarui.');
    }
}
