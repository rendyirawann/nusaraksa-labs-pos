<?php

namespace App\Http\Requests\Platform;

use App\Enums\BusinessType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Superadmin mendaftarkan toko baru beserta akun pemiliknya. */
class TenantStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['owner_email' => Str::lower(trim((string) $this->input('owner_email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'business_type' => ['required', Rule::enum(BusinessType::class)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'city' => ['nullable', 'string', 'max:80'],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')],
            'owner_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['owner_email.unique' => 'Email pemilik sudah dipakai akun lain.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama toko',
            'business_type' => 'jenis usaha',
            'phone' => 'telepon',
            'city' => 'kota',
            'plan_id' => 'paket',
            'owner_name' => 'nama pemilik',
            'owner_email' => 'email pemilik',
            'owner_password' => 'kata sandi pemilik',
        ];
    }
}
