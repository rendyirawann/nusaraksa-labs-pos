<?php

namespace App\Http\Requests\Platform;

use App\Enums\Module;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Simpan / ubah paket langganan. */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $features = collect(preg_split('/\r\n|\r|\n/', (string) $this->input('features_text')))
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->values()
            ->all();

        $this->merge([
            'code' => Str::slug((string) $this->input('code'), '_'),
            'price_monthly' => preg_replace('/\D/', '', (string) $this->input('price_monthly')) ?: 0,
            'max_users' => $this->filled('max_users') ? $this->input('max_users') : 0,
            'max_products' => $this->filled('max_products') ? $this->input('max_products') : 0,
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'modules' => array_values(array_filter((array) $this->input('modules', []))),
            'features' => $features,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $plan = $this->route('plan');

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('plans', 'code')->ignore($plan)],
            'name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'price_monthly' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'max_users' => ['required', 'integer', 'min:0', 'max:100000'],
            'max_products' => ['required', 'integer', 'min:0', 'max:1000000'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['string', Rule::in(array_keys(Module::options()))],
            'features' => ['array', 'max:20'],
            'features.*' => ['string', 'max:120'],
            'is_contact_only' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => 'Kode paket sudah dipakai.',
            'modules.required' => 'Pilih minimal satu modul.',
            'modules.min' => 'Pilih minimal satu modul.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'name' => 'nama paket',
            'price_monthly' => 'harga per bulan',
            'max_users' => 'batas staf',
            'max_products' => 'batas produk',
            'modules' => 'modul',
            'features' => 'poin fitur',
            'sort_order' => 'urutan',
        ];
    }
}
