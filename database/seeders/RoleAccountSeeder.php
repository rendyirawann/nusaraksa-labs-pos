<?php

namespace Database\Seeders;

use App\Enums\BusinessType;
use App\Enums\Role;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Satu toko contoh beserta akun untuk setiap peran toko.
 *
 * Semua akun memakai kata sandi admin123 agar mudah dicoba setelah
 * instalasi. Ganti atau nonaktifkan akun ini sebelum dipakai pelanggan sungguhan.
 *
 * | Peran   | Email              |
 * |---------|--------------------|
 * | owner   | owner@gmail.com    |
 * | admin   | admin@gmail.com    |
 * | kasir   | kasir@gmail.com    |
 * | kitchen | kitchen@gmail.com  |
 */
class RoleAccountSeeder extends Seeder
{
    public const PASSWORD = 'admin123';

    public const TENANT_CODE = 'DEMO001';

    /** @var array<string, array{name:string, email:string, username:string, no_wa:string}> */
    public const ACCOUNTS = [
        'owner' => ['name' => 'Raka Pratama', 'email' => 'owner@gmail.com', 'username' => 'owner', 'no_wa' => '081200000001'],
        'admin' => ['name' => 'Sinta Maharani', 'email' => 'admin@gmail.com', 'username' => 'admin', 'no_wa' => '081200000002'],
        'kasir' => ['name' => 'Dimas Saputra', 'email' => 'kasir@gmail.com', 'username' => 'kasir', 'no_wa' => '081200000003'],
        'kitchen' => ['name' => 'Bu Wati', 'email' => 'kitchen@gmail.com', 'username' => 'kitchen', 'no_wa' => '081200000004'],
    ];

    public function run(): void
    {
        $plan = Plan::where('code', 'business')->first() ?? Plan::query()->orderBy('sort_order')->first();

        $tenant = Tenant::withTrashed()->updateOrCreate(
            ['code' => self::TENANT_CODE],
            [
                'name' => 'Kedai Senja',
                'business_type' => BusinessType::Cafe,
                'phone' => '081200000001',
                'email' => 'owner@gmail.com',
                'address' => 'Jl. Melati No. 12',
                'city' => 'Bandung',
                'plan_id' => $plan?->id,
                'status' => TenantStatus::Active,
                'subscription_ends_at' => now()->addYear()->endOfDay(),
                'tax_percent' => 10,
                'service_percent' => 0,
                'receipt_header' => 'Kedai Senja · Jl. Melati No. 12, Bandung',
                'receipt_footer' => 'Terima kasih, sampai ketemu lagi.',
                'use_tables' => true,
            ]
        );

        if ($tenant->trashed()) {
            $tenant->restore();
        }

        foreach (self::ACCOUNTS as $role => $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'no_wa' => $account['no_wa'],
                    'password' => self::PASSWORD,
                    'is_active' => true,
                ]
            );
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->syncRoles([Role::from($role)->value]);
        }

        $this->command?->info('Akun toko contoh (' . $tenant->name . '): ' . implode(', ', array_column(self::ACCOUNTS, 'email')));
    }
}
