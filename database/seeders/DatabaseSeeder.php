<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Urutan seeding:
 * 1. Permission & peran
 * 2. Paket langganan
 * 3. Superadmin (superadmin@gmail.com / admin123)
 * 4. Toko contoh + akun tiap peran (owner/admin/kasir/kitchen@gmail.com, admin123)
 * 5. Data demo & riwayat transaksi (dilewati di production kecuali SEED_DEMO=true)
 *
 * Model event sengaja tidak dimatikan: UUID user dan tenant_id otomatis
 * bergantung pada event "creating".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            PlanSeeder::class,
            SuperAdminSeeder::class,
            RoleAccountSeeder::class,
        ]);

        if (! app()->isProduction() || config('app.seed_demo')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
