<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat semua permission dan peran beserta hak aksesnya.
 * Aman dijalankan berulang (idempotent) di server.
 */
class RolePermissionSeeder extends Seeder
{
    /** Semua permission yang dipakai route, menu, dan policy. */
    public const PERMISSIONS = [
        // Menu / halaman
        'view_dashboard', 'view_kasir', 'view_kitchen', 'view_orders', 'view_data_master',
        'view_report', 'view_expense', 'view_inventory', 'view_help',
        // Pengaturan toko
        'manage_store_settings', 'manage_staff', 'view_billing',
        // Operasional
        'shift.operate', 'order.create', 'order.pay', 'order.void', 'order.delete',
        'sales.target', 'product.manage', 'table.manage', 'promo.manage',
        'customer.manage', 'inventory.manage', 'expense.manage',
        // Platform (Superadmin)
        'view_resources', 'view_tenants', 'view_plans', 'view_subscriptions',
        'user.show', 'user.create', 'user.edit', 'user.delete', 'user.massdelete', 'user.ban',
        'role.show', 'role.create', 'role.edit', 'role.delete', 'role.massdelete',
    ];

    /** @return array<string, list<string>> */
    public static function matrix(): array
    {
        $platform = [
            'view_resources', 'view_tenants', 'view_plans', 'view_subscriptions',
            'user.show', 'user.create', 'user.edit', 'user.delete', 'user.massdelete', 'user.ban',
            'role.show', 'role.create', 'role.edit', 'role.delete', 'role.massdelete',
        ];

        return [
            RoleEnum::Superadmin->value => self::PERMISSIONS,
            RoleEnum::Owner->value => array_values(array_diff(self::PERMISSIONS, $platform)),
            RoleEnum::Admin->value => [
                'view_dashboard', 'view_kasir', 'view_kitchen', 'view_orders', 'view_data_master',
                'view_report', 'view_expense', 'view_inventory', 'view_help',
                'shift.operate', 'order.create', 'order.pay', 'order.void', 'sales.target',
                'product.manage', 'table.manage', 'promo.manage', 'customer.manage',
                'inventory.manage', 'expense.manage',
            ],
            RoleEnum::Cashier->value => [
                'view_dashboard', 'view_kasir', 'view_orders', 'view_expense', 'view_help',
                'shift.operate', 'order.create', 'order.pay', 'customer.manage', 'expense.manage',
            ],
            RoleEnum::Kitchen->value => [
                'view_kitchen', 'view_help',
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        foreach (self::matrix() as $roleName => $permissions) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'])
                ->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
