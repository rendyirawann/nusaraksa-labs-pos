<?php

namespace App\Enums;

/**
 * Jenis mutasi stok bahan baku.
 */
enum StockMovementType: string
{
    case Purchase = 'purchase';
    case Usage = 'usage';
    case Sale = 'sale';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case Waste = 'waste';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Pembelian',
            self::Usage => 'Pemakaian manual',
            self::Sale => 'Terpakai penjualan',
            self::Return => 'Kembali dari pembatalan',
            self::Adjustment => 'Penyesuaian / opname',
            self::Waste => 'Rusak / terbuang',
        };
    }

    /**
     * Daftar value => label, untuk dropdown dan validasi.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
