<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\KitchenStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Pos\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/**
 * Layar dapur (KDS). Data diambil berkala (polling) supaya tetap jalan
 * tanpa websocket; tiap permintaan dihitung di limiter "poll" per user.
 */
class KitchenController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(): View
    {
        return view('backend.pos.kitchen.index', [
            'statuses' => KitchenStatus::options(),
        ]);
    }

    public function data(): JsonResponse
    {
        $orders = Order::query()
            ->with(['items', 'diningTable:id,code'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::Ready])
            ->whereHas('items', fn ($q) => $q->where('kitchen_status', '!=', KitchenStatus::Served))
            ->oldest('id')
            ->limit(80)
            ->get();

        return response()->json([
            'status' => 'success',
            'server_time' => now()->toIso8601String(),
            'data' => OrderResource::collection($orders)->resolve(),
        ]);
    }

    public function updateItem(KitchenStatusRequest $request, int $item): JsonResponse
    {
        $orderItem = OrderItem::query()->whereHas('order')->findOrFail($item);
        $order = $this->orders->setKitchenStatus($orderItem, $request->kitchenStatus());

        return response()->json(['status' => 'success', 'message' => 'Status item diperbarui.', 'data' => (new OrderResource($order->load(['items', 'diningTable:id,code'])))->resolve()]);
    }

    public function updateOrder(KitchenStatusRequest $request, Order $order): JsonResponse
    {
        $order = $this->orders->setOrderKitchenStatus($order, $request->kitchenStatus());

        return response()->json(['status' => 'success', 'message' => 'Status pesanan diperbarui.', 'data' => (new OrderResource($order->load(['items', 'diningTable:id,code'])))->resolve()]);
    }
}
