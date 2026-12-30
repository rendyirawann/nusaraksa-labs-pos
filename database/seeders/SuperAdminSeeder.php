<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Akun Superadmin pengelola platform.
 *
 * Kata sandi bawaan admin123 sengaja sederhana untuk instalasi awal.
 * WAJIB diganti setelah login pertama di server production.
 */
class SuperAdminSeeder extends Seeder
{
    public const EMAIL = 'superadmin@gmail.com';

    public const PASSWORD = 'admin123';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::updateOrCreate(
            ['email' => self::EMAIL],
            [
                'tenant_id' => null,
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'password' => self::PASSWORD,
                'no_wa' => '081200000000',
                'is_active' => true,
            ]
        );
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->syncRoles([Role::Superadmin->value]);

        $this->command?->info('Superadmin: ' . self::EMAIL . ' (kata sandi bawaan dari seeder, segera ganti di production)');
    }
}
