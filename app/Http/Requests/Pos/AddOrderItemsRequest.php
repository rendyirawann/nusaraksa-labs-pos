<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;

/** Menambah item ke pesanan yang belum dibayar. */
class AddOrderItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return OrderItemsRule::rules();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return OrderItemsRule::attributes();
    }

    /** @return list<array{product_id:int, quantity:int, addon_ids:list<int>, notes:?string}> */
    public function orderItems(): array
    {
        return OrderItemsRule::normalize($this->validated('items'));
    }
}
