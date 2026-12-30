<?php

namespace App\Http\Requests\Pos\Store;

use App\Enums\BusinessType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah profil toko, pajak/layanan, dan teks struk. */
class StoreProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_store_settings') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $percent = fn ($v) => $v === null || $v === '' ? 0 : str_replace(',', '.', trim((string) $v));

        $this->merge([
            'tax_percent' => $percent($this->input('tax_percent')),
            'service_percent' => $percent($this->input('service_percent')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::enum(BusinessType::class)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            // SVG sengaja tidak diterima (bisa berisi script).
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:1024'],
            'remove_logo' => ['sometimes', 'boolean'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'service_percent' => ['required', 'numeric', 'min:0', 'max:100', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'use_tables' => ['sometimes', 'boolean'],
            'receipt_header' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WEBP.',
            'logo.mimetypes' => 'Logo harus berformat JPG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 1 MB.',
            'tax_percent.regex' => 'Pajak maksimal dua angka di belakang koma.',
            'service_percent.regex' => 'Biaya layanan maksimal dua angka di belakang koma.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama toko',
            'business_type' => 'jenis usaha',
            'phone' => 'telepon',
            'address' => 'alamat',
            'city' => 'kota',
            'tax_percent' => 'pajak',
            'service_percent' => 'biaya layanan',
            'receipt_header' => 'kepala struk',
            'receipt_footer' => 'kaki struk',
        ];
    }
}
