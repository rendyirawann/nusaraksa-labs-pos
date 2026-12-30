<?php

namespace App\Http\Requests\Pos\Master;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah bahan baku. Stok hanya berubah lewat mutasi stok. */
class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('inventory.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $decimal = fn ($v) => ($v === null || $v === '') ? null : str_replace(',', '.', trim((string) $v));

        $this->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $this->input('name'))),
            'unit' => mb_strtolower(trim((string) $this->input('unit'))),
        ]);

        // Angka hanya dinormalkan bila dikirim, supaya field yang tidak dikirim tetap tidak ada.
        foreach (['min_stock', 'cost_per_unit', 'initial_stock'] as $key) {
            if ($this->exists($key)) {
                $this->merge([$key => $decimal($this->input($key))]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $creating = $this->route('ingredient') === null;

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('ingredients', 'name')->where('tenant_id', $tenantId)->ignore($this->route('ingredient'))],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'is_active' => ['sometimes', 'boolean'],
            'initial_stock' => $creating ? ['nullable', 'numeric', 'min:0', 'max:99999999999'] : ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Bahan dengan nama ini sudah ada.',
            'initial_stock.prohibited' => 'Stok diubah lewat menu mutasi stok, bukan dari form ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama bahan',
            'unit' => 'satuan',
            'min_stock' => 'stok minimum',
            'cost_per_unit' => 'harga per satuan',
            'initial_stock' => 'stok awal',
        ];
    }
}
