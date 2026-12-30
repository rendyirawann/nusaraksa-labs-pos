<?php

namespace App\Support;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

/**
 * Satu sumber menu panel admin, dipakai menu horizontal (desktop) dan
 * drawer (mobile). Item hanya tampil bila route-nya ada, user punya
 * permission-nya, dan (untuk fitur toko) modulnya termasuk paket toko.
 *
 * Bentuk item: [label, route, icon, permission?, module?, active pattern?]
 */
final class Navigation
{
    /**
     * @return list<array{label:string, icon:string, items: list<array{label:string, route:string, icon:string, active:string}>}>
     */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $context = app(TenantContext::class);
        $tenant = $context->tenant();
        $isSuperadmin = $user->isSuperadmin();

        $groups = [];

        // Menu toko tampil untuk staf toko, atau Superadmin yang sedang mengoperasikan toko.
        if (! $isSuperadmin || $tenant !== null) {
            $groups = [
                self::group('Operasional', 'ki-handcart', [
                    ['Kasir', 'pos.cashier', 'ki-handcart', 'view_kasir', 'kasir', 'admin/kasir*'],
                    ['Layar dapur', 'pos.kitchen', 'ki-courier', 'view_kitchen', 'kitchen', 'admin/dapur*'],
                    ['Pesanan', 'pos.orders.index', 'ki-receipt-square', 'view_orders', 'kasir', 'admin/pesanan*'],
                    ['Shift kasir', 'pos.shifts.index', 'ki-time', 'shift.operate', 'kasir', 'admin/shift*'],
                ]),
                self::group('Katalog', 'ki-category', [
                    ['Kategori', 'pos.categories.index', 'ki-category', 'view_data_master', 'data_master', 'admin/kategori*'],
                    ['Produk', 'pos.products.index', 'ki-coffee', 'view_data_master', 'data_master', 'admin/produk*'],
                    ['Meja', 'pos.tables.index', 'ki-element-plus', 'view_data_master', 'tables', 'admin/meja*'],
                    ['Promo', 'pos.promos.index', 'ki-discount', 'view_data_master', 'promo', 'admin/promo*'],
                    ['Pelanggan', 'pos.customers.index', 'ki-people', 'view_data_master', 'customers', 'admin/pelanggan*'],
                ]),
                self::group('Stok & keuangan', 'ki-chart-simple', [
                    ['Bahan baku', 'pos.ingredients.index', 'ki-basket', 'view_inventory', 'inventory', 'admin/bahan*'],
                    ['Mutasi stok', 'pos.stock-movements.index', 'ki-arrows-loop', 'view_inventory', 'inventory', 'admin/mutasi-stok*'],
                    ['Pengeluaran', 'pos.expenses.index', 'ki-wallet', 'view_expense', 'expenses', 'admin/pengeluaran*'],
                    ['Laporan penjualan', 'pos.reports.sales', 'ki-chart-line-up', 'view_report', 'report_sales', 'admin/laporan/penjualan*'],
                    ['Laporan produk', 'pos.reports.items', 'ki-chart-pie-simple', 'view_report', 'report_items', 'admin/laporan/produk*'],
                ]),
                self::group('Toko', 'ki-shop', [
                    ['Profil toko', 'pos.store.edit', 'ki-shop', 'manage_store_settings', null, 'admin/toko/profil*'],
                    ['Staf', 'pos.staff.index', 'ki-profile-user', 'manage_staff', 'staff', 'admin/toko/staf*'],
                    ['Langganan', 'pos.billing.index', 'ki-crown', 'view_billing', null, 'admin/toko/langganan*'],
                ]),
            ];
        }

        if ($isSuperadmin) {
            $groups[] = self::group('Platform', 'ki-abstract-26', [
                ['Toko', 'platform.tenants.index', 'ki-shop', 'view_tenants', null, 'admin/platform/toko*'],
                ['Paket', 'platform.plans.index', 'ki-price-tag', 'view_plans', null, 'admin/platform/paket*'],
                ['Pengajuan langganan', 'platform.subscriptions.index', 'ki-crown', 'view_subscriptions', null, 'admin/platform/langganan*'],
                ['Users', 'users.index', 'ki-user', 'view_resources', null, 'admin/users*'],
                ['Roles & permissions', 'roles.index', 'ki-shield-tick', 'view_resources', null, 'admin/roles*'],
                ['Settings', 'settings.index', 'ki-setting-2', 'view_resources', null, 'admin/settings*'],
            ]);
        }

        return array_values(array_filter(array_map(
            fn (array $group) => self::filter($group, $user, $tenant),
            $groups,
        )));
    }

    /**
     * @param  list<array{0:string,1:string,2:string,3:?string,4:?string,5:string}>  $items
     * @return array{label:string, icon:string, items: list<array{label:string, route:string, icon:string, permission:?string, module:?string, active:string}>}
     */
    private static function group(string $label, string $icon, array $items): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'items' => array_map(fn (array $i) => [
                'label' => $i[0],
                'route' => $i[1],
                'icon' => $i[2],
                'permission' => $i[3],
                'module' => $i[4],
                'active' => $i[5],
            ], $items),
        ];
    }

    /**
     * @param  array{label:string, icon:string, items: list<array<string, mixed>>}  $group
     * @return array{label:string, icon:string, items: list<array{label:string, route:string, icon:string, active:string}>}|null
     */
    private static function filter(array $group, User $user, ?Tenant $tenant): ?array
    {
        $group['items'] = array_values(array_filter($group['items'], function (array $item) use ($user, $tenant) {
            if (! Route::has($item['route'])) {
                return false;
            }

            if ($item['permission'] !== null && ! $user->can($item['permission'])) {
                return false;
            }

            return $item['module'] === null || $tenant === null || $tenant->hasModule($item['module']);
        }));

        return $group['items'] === [] ? null : $group;
    }

    /** Apakah salah satu item grup sedang aktif. */
    public static function groupActive(array $group): bool
    {
        foreach ($group['items'] as $item) {
            if (request()->is($item['active'])) {
                return true;
            }
        }

        return false;
    }
}
