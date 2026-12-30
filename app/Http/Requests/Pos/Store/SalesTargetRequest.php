<?php

namespace App\Http\Requests\Pos\Store;

use Illuminate\Foundation\Http\FormRequest;

/** Atur target omzet harian toko. */
class SalesTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales.target') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'target_amount' => preg_replace('/\D/', '', (string) $this->input('target_amount')),
            'date' => $this->input('date') ?: today()->toDateString(),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'target_amount' => ['required', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['date' => 'tanggal', 'target_amount' => 'target omzet'];
    }
}
