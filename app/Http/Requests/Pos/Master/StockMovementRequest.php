<?php

namespace App\Http\Requests\Pos\Master;

use App\Enums\StockMovementType;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Catat mutasi stok manual: pembelian, pemakaian, terbuang, atau opname. */
class StockMovementRequest extends FormRequest
{
    /** Jenis yang boleh dicatat manual (penjualan & retur datang dari pesanan). */
    public const MANUAL_TYPES = [
        StockMovementType::Purchase,
        StockMovementType::Usage,
        StockMovementType::Waste,
        StockMovementType::Adjustment,
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('inventory.manage') ?? false;
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        $options = [];
        foreach (self::MANUAL_TYPES as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }

    protected function prepareForValidation(): void
    {
        $decimal = fn ($v) => ($v === null || $v === '') ? null : str_replace(',', '.', trim((string) $v));
        $isPurchase = $this->input('type') === StockMovementType::Purchase->value;

        $this->merge([
            'quantity' => $decimal($this->input('quantity')),
            'unit_cost' => $isPurchase ? $decimal($this->input('unit_cost')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $isAdjustment = $this->input('type') === StockMovementType::Adjustment->value;

        return [
            'ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')->where('tenant_id', $tenantId)],
            'type' => ['required', Rule::in(array_keys(self::typeOptions()))],
            'quantity' => ['required', 'numeric', $isAdjustment ? 'min:0' : 'gt:0', 'max:99999999999'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'quantity.gt' => 'Jumlah harus lebih dari 0.',
            'quantity.min' => 'Hasil hitung stok tidak boleh negatif.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'ingredient_id' => 'bahan',
            'type' => 'jenis mutasi',
            'quantity' => 'jumlah',
            'unit_cost' => 'harga per satuan',
            'notes' => 'catatan',
        ];
    }
}
