<?php

namespace App\Http\Requests\Pos\Store;

use App\Enums\Role;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Tambah / ubah akun staf toko. Peran pemilik tidak bisa diberikan di sini. */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->route('staff');

        // Akun di luar toko aktif diperlakukan seolah tidak ada.
        if ($staff instanceof User) {
            abort_unless(
                $staff->tenant_id !== null && (int) $staff->tenant_id === app(TenantContext::class)->id() && ! $staff->isSuperadmin(),
                404,
            );
        }

        return $this->user()?->can('manage_staff') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'username' => Str::lower(trim((string) $this->input('username'))),
            'no_wa' => $this->filled('no_wa') ? preg_replace('/[^\d+]/', '', (string) $this->input('no_wa')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $staff */
        $staff = $this->route('staff');
        $staffId = $staff instanceof User ? $staff->getKey() : null;
        $editingOwner = $staff instanceof User && $staff->isOwner();

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staffId)],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($staffId)],
            'no_wa' => ['nullable', 'string', 'min:8', 'max:20'],
            'role' => $editingOwner
                ? ['nullable']
                : ['required', Rule::in(array_keys(Role::staffOptions()))],
            'password' => $staffId === null
                ? ['required', 'string', Password::defaults()]
                : ['nullable', 'string', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'username.unique' => 'Username ini sudah dipakai akun lain.',
            'role.in' => 'Pilih peran admin, kasir, atau dapur.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'no_wa' => 'nomor WhatsApp',
            'role' => 'peran',
            'password' => 'kata sandi',
        ];
    }
}
