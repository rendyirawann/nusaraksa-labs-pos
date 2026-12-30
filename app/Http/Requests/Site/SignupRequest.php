<?php

namespace App\Http\Requests\Site;

use App\Enums\BusinessType;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi pendaftaran toko baru dari situs publik.
 */
class SignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'no_wa' => preg_replace('/[^0-9+]/', '', (string) $this->input('no_wa')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'min:3', 'max:120'],
            'business_type' => ['required', Rule::enum(BusinessType::class)],
            'city' => ['nullable', 'string', 'max:80'],
            'plan' => ['nullable', 'string', Rule::exists(Plan::class, 'code')->where(fn ($q) => $q->where('is_active', true)->where('is_contact_only', false))],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'no_wa' => ['nullable', 'string', 'min:9', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'store_name' => 'nama toko',
            'business_type' => 'jenis usaha',
            'city' => 'kota',
            'plan' => 'paket',
            'name' => 'nama Anda',
            'email' => 'email',
            'no_wa' => 'nomor WhatsApp',
            'password' => 'kata sandi',
            'terms' => 'persetujuan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau pakai email lain.',
            'terms.accepted' => 'Centang persetujuan untuk melanjutkan.',
        ];
    }

    /**
     * Data tenant untuk TenantService::register().
     *
     * @return array{name:string, business_type:string, city:string|null, phone:string|null, email:string, plan_id:int|null}
     */
    public function tenantData(): array
    {
        $planCode = $this->validated('plan');

        return [
            'name' => $this->validated('store_name'),
            'business_type' => $this->validated('business_type'),
            'city' => $this->validated('city'),
            'phone' => $this->validated('no_wa'),
            'email' => $this->validated('email'),
            'plan_id' => $planCode ? Plan::where('code', $planCode)->value('id') : null,
        ];
    }

    /**
     * Data akun pemilik untuk TenantService::register().
     *
     * @return array{name:string, email:string, password:string, no_wa:string|null}
     */
    public function ownerData(): array
    {
        return [
            'name' => $this->validated('name'),
            'email' => $this->validated('email'),
            'password' => $this->validated('password'),
            'no_wa' => $this->validated('no_wa'),
        ];
    }
}
