<?php

namespace App\Http\Requests\Pos\Master;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah meja. */
class DiningTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('table.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'area' => trim((string) $this->input('area')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('dining_tables', 'code')->where('tenant_id', $tenantId)->ignore($this->route('table'))],
            'area' => ['nullable', 'string', 'max:60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['code.unique' => 'Kode meja ini sudah dipakai.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['code' => 'kode meja', 'area' => 'area', 'capacity' => 'kapasitas'];
    }
}
