<?php

namespace App\Enums;

/**
 * Modul fitur yang dibuka oleh paket langganan (kolom plans.modules).
 */
enum Module: string
{
    case Cashier = 'kasir';
    case Kitchen = 'kitchen';
    case MasterData = 'data_master';
    case Tables = 'tables';
    case Promo = 'promo';
    case Customers = 'customers';
    case Inventory = 'inventory';
    case Expenses = 'expenses';
    case SalesReport = 'report_sales';
    case ItemReport = 'report_items';
    case Staff = 'staff';
    case MobileApp = 'mobile_app';

    public function label(): string
    {
        return match ($this) {
            self::Cashier => 'Kasir satu layar',
            self::Kitchen => 'Layar dapur',
            self::MasterData => 'Kategori & produk',
            self::Tables => 'Manajemen meja',
            self::Promo => 'Promo & voucher',
            self::Customers => 'Data pelanggan',
            self::Inventory => 'Stok bahan & resep',
            self::Expenses => 'Pengeluaran',
            self::SalesReport => 'Laporan penjualan',
            self::ItemReport => 'Laporan per produk',
            self::Staff => 'Kelola staf',
            self::MobileApp => 'Aplikasi Android',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
