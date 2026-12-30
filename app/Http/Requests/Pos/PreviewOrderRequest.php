<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;

/** Pratinjau total & promo tanpa menyimpan pesanan. */
class PreviewOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return OrderItemsRule::rules() + [
            'promo_code' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return OrderItemsRule::attributes() + ['promo_code' => 'kode promo'];
    }

    /** @return list<array{product_id:int, quantity:int, addon_ids:list<int>, notes:?string}> */
    public function orderItems(): array
    {
        return OrderItemsRule::normalize($this->validated('items'));
    }
}
