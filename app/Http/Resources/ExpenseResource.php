<?php

namespace App\Http\Resources;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expense */
class ExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => EnumValue::of($this->category),
            'description' => $this->description,
            'amount' => (int) $this->amount,
            'from_cash_drawer' => (bool) $this->from_cash_drawer,
            'spent_at' => $this->spent_at?->toIso8601String(),
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
        ];
    }
}
