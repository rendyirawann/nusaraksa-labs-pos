<?php

namespace App\Http\Resources;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shift */
class ShiftResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value,
            'cashier' => $this->whenLoaded('user', fn () => ['id' => $this->user?->id, 'name' => $this->user?->name]),
            'opened_at' => $this->opened_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'opening_cash' => (int) $this->opening_cash,
            'expected_cash' => $this->expected_cash !== null ? (int) $this->expected_cash : null,
            'actual_cash' => $this->actual_cash !== null ? (int) $this->actual_cash : null,
            'cash_difference' => $this->cash_difference !== null ? (int) $this->cash_difference : null,
            'total_sales' => (int) $this->total_sales,
            'cash_sales' => (int) $this->cash_sales,
            'non_cash_sales' => (int) $this->non_cash_sales,
            'cash_expenses' => (int) $this->cash_expenses,
            'total_orders' => (int) $this->total_orders,
            'notes' => $this->notes,
        ];
    }
}
