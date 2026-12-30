<?php

namespace App\Http\Requests\Platform;

use App\Enums\BusinessType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Superadmin mengubah profil & paket toko. */
class TenantUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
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
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')],
            'trial_ends_at' => ['nullable', 'date_format:Y-m-d'],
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
            'plan_id' => 'paket',
            'trial_ends_at' => 'akhir masa coba',
        ];
    }
}
