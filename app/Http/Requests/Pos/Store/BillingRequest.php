<?php

namespace App\Http\Requests\Pos\Store;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Pengajuan perpanjangan / upgrade paket oleh pemilik toko. */
class BillingRequest extends FormRequest
{
    /** Lama langganan yang bisa dipilih (bulan). */
    public const PERIODS = [1, 3, 6, 12];

    /** Cara bayar manual yang diterima. */
    public const METHODS = [
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS (manual)',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('view_billing') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where(fn ($q) => $q->where('is_active', true)->where('is_contact_only', false))],
            'period_months' => ['required', 'integer', Rule::in(self::PERIODS)],
            'payment_method' => ['required', Rule::in(array_keys(self::METHODS))],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['plan_id.exists' => 'Paket ini tidak bisa diajukan lewat formulir. Hubungi kami untuk paket khusus.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'plan_id' => 'paket',
            'period_months' => 'lama langganan',
            'payment_method' => 'cara bayar',
            'payment_reference' => 'nomor referensi',
            'notes' => 'catatan',
        ];
    }
}
