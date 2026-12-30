<?php

namespace App\Http\Requests\Pos;

use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Membuat pesanan baru dari kasir web atau aplikasi Android. */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.create') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...OrderItemsRule::rules(),
            'order_type' => ['required', Rule::enum(OrderType::class)],
            'dining_table_id' => ['nullable', 'integer', Rule::exists('dining_tables', 'id')->where('tenant_id', $this->tenantId())],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('tenant_id', $this->tenantId())],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pay_now' => ['sometimes', 'boolean'],
            'payment_method' => ['nullable', 'required_if:pay_now,true,1', Rule::enum(PaymentMethod::class)],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'client_txn_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return OrderItemsRule::attributes() + [
            'order_type' => 'jenis pesanan',
            'dining_table_id' => 'meja',
            'customer_id' => 'pelanggan',
            'customer_name' => 'nama pelanggan',
            'promo_code' => 'kode promo',
            'payment_method' => 'metode bayar',
            'paid_amount' => 'uang diterima',
        ];
    }

    /** @return array<string, mixed> */
    public function payload(string $source): array
    {
        $data = $this->validated();
        $data['items'] = OrderItemsRule::normalize($data['items']);
        $data['pay_now'] = $this->boolean('pay_now');
        $data['source'] = $source;

        return $data;
    }

    private function tenantId(): ?int
    {
        return app(TenantContext::class)->id();
    }
}
