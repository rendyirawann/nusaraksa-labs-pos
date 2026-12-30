<?php

namespace Database\Seeders;

use App\Enums\Module;
use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Paket langganan bawaan. Harga dalam rupiah per bulan; ubah lewat menu
 * Paket di panel Superadmin bila perlu.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $basic = [
            Module::Cashier, Module::Kitchen, Module::MasterData, Module::Tables,
            Module::Expenses, Module::SalesReport, Module::MobileApp,
        ];

        $plans = [
            [
                'code' => 'basic',
                'name' => 'Basic',
                'tagline' => 'Untuk kedai dengan satu kasir.',
                'price_monthly' => 149000,
                'max_users' => 3,
                'max_products' => 150,
                'modules' => $basic,
                'features' => ['3 akun staf', 'Kasir web & Android', 'Layar dapur', 'Laporan penjualan harian'],
                'is_featured' => false,
                'is_contact_only' => false,
                'sort_order' => 1,
            ],
            [
                'code' => 'business',
                'name' => 'Business',
                'tagline' => 'Stok bahan, promo, dan laporan lengkap.',
                'price_monthly' => 299000,
                'max_users' => 15,
                'max_products' => 1000,
                'modules' => Module::cases(),
                'features' => ['15 akun staf', 'Stok bahan & resep (HPP)', 'Promo & data pelanggan', 'Laporan per produk & per jam'],
                'is_featured' => true,
                'is_contact_only' => false,
                'sort_order' => 2,
            ],
            [
                'code' => 'custom',
                'name' => 'Custom',
                'tagline' => 'Banyak cabang atau kebutuhan khusus.',
                'price_monthly' => 0,
                'max_users' => 0,
                'max_products' => 0,
                'modules' => Module::cases(),
                'features' => ['Staf & produk tanpa batas', 'Pendampingan setup', 'Integrasi sesuai kebutuhan'],
                'is_featured' => false,
                'is_contact_only' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            $plan['modules'] = array_map(fn (Module $m) => $m->value, $plan['modules']);

            Plan::updateOrCreate(['code' => $plan['code']], $plan + ['is_active' => true]);
        }
    }
}
