<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Aktivasi / perpanjangan langganan toko secara langsung oleh Superadmin. */
class TenantActivateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('amount')) {
            $this->merge(['amount' => preg_replace('/\D/', '', (string) $this->input('amount'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')],
            'months' => ['required', 'integer', 'min:1', 'max:36'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'plan_id' => 'paket',
            'months' => 'lama langganan',
            'amount' => 'nominal',
            'payment_reference' => 'nomor referensi',
        ];
    }
}
