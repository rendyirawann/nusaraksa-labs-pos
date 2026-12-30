<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_no' => $this->invoice_no,
            'queue_number' => $this->queue_number,
            'order_type' => EnumValue::of($this->order_type),
            'status' => EnumValue::of($this->status),
            'payment_status' => EnumValue::of($this->payment_status),
            'payment_method' => EnumValue::of($this->payment_method),
            'customer_name' => $this->customer_name,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->name] : null),
            'table' => $this->whenLoaded('diningTable', fn () => $this->diningTable ? ['id' => $this->diningTable->id, 'code' => $this->diningTable->code] : null),
            'cashier' => $this->whenLoaded('cashier', fn () => $this->cashier ? ['id' => $this->cashier->id, 'name' => $this->cashier->name] : null),
            'subtotal' => (int) $this->subtotal,
            'discount' => (int) $this->discount,
            'service_charge' => (int) $this->service_charge,
            'tax' => (int) $this->tax,
            'total' => (int) $this->total,
            'paid_amount' => (int) $this->paid_amount,
            'change_amount' => (int) $this->change_amount,
            'notes' => $this->notes,
            'source' => $this->source,
            'cancel_reason' => $this->cancel_reason,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->product_name,
                'unit_price' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'addons' => $item->addons ?? [],
                'addons_total' => (int) $item->addons_total,
                'subtotal' => (int) $item->subtotal,
                'notes' => $item->notes,
                'kitchen_status' => EnumValue::of($item->kitchen_status),
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
