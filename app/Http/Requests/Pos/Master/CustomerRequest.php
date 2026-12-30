<?php

namespace App\Http\Requests\Pos\Master;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah data pelanggan. */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('customer.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Nomor HP disimpan tanpa spasi/strip agar pencarian & cek duplikat konsisten.
        $phone = preg_replace('/[\s().-]/', '', (string) $this->input('phone'));

        $this->merge([
            'phone' => $phone === '' ? null : $phone,
            'email' => trim((string) $this->input('email')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{6,20}$/', Rule::unique('customers', 'phone')->where('tenant_id', $tenantId)->ignore($this->route('customer'))],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.unique' => 'Nomor HP ini sudah terdaftar untuk pelanggan lain.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka (boleh diawali +).',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => 'nama', 'phone' => 'nomor HP', 'email' => 'email', 'notes' => 'catatan'];
    }
}
