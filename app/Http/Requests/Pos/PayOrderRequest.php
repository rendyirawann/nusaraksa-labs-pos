<?php

namespace App\Http\Requests\Pos;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pembayaran pesanan. Untuk tunai, uang diterima wajib >= total (dicek di service). */
class PayOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.pay') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_amount' => ['nullable', 'required_if:payment_method,cash', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['payment_method' => 'metode bayar', 'paid_amount' => 'uang diterima'];
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('payment_method'));
    }
}
