<?php

namespace App\Http\Requests\Pos\Master;

use App\Enums\PromoType;
use App\Models\Promo;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah promo. Nilai: persen (1–100) atau rupiah. */
class PromoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('promo.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $digits = fn ($v) => ($v === null || $v === '') ? null : preg_replace('/\D/', '', (string) $v);
        $isPercent = $this->input('type') === PromoType::Percent->value;

        $this->merge([
            'code' => strtoupper(preg_replace('/\s+/', '', (string) $this->input('code'))),
            'value' => $digits($this->input('value')),
            'min_subtotal' => $digits($this->input('min_subtotal')),
            // Batas potongan hanya relevan untuk promo persen.
            'max_discount' => $isPercent ? $digits($this->input('max_discount')) : null,
            'usage_limit' => $digits($this->input('usage_limit')),
            'starts_at' => $this->input('starts_at') ?: null,
            'ends_at' => $this->input('ends_at') ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        /** @var Promo|null $promo */
        $promo = $this->route('promo');
        $isPercent = $this->input('type') === PromoType::Percent->value;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promos', 'code')->where('tenant_id', $tenantId)->ignore($promo)],
            'type' => ['required', Rule::in(PromoType::values())],
            'value' => ['required', 'integer', 'min:1', $isPercent ? 'max:100' : 'max:100000000'],
            'min_subtotal' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:' . max(1, (int) $promo?->used_count), 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode promo ini sudah dipakai.',
            'code.regex' => 'Kode hanya boleh huruf, angka, strip, atau garis bawah tanpa spasi.',
            'value.max' => $this->input('type') === PromoType::Percent->value ? 'Persen potongan maksimal 100.' : 'Nilai potongan terlalu besar.',
            'ends_at.after' => 'Waktu berakhir harus setelah waktu mulai.',
            'usage_limit.min' => 'Kuota tidak boleh lebih kecil dari jumlah yang sudah terpakai (:min).',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama promo',
            'code' => 'kode promo',
            'type' => 'jenis potongan',
            'value' => 'nilai potongan',
            'min_subtotal' => 'minimal belanja',
            'max_discount' => 'maksimal potongan',
            'starts_at' => 'waktu mulai',
            'ends_at' => 'waktu berakhir',
            'usage_limit' => 'kuota',
        ];
    }
}
