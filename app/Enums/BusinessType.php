<?php

namespace App\Enums;

/**
 * Jenis usaha tenant.
 */
enum BusinessType: string
{
    case Cafe = 'cafe';
    case Restaurant = 'restaurant';
    case Bakery = 'bakery';
    case Retail = 'retail';
    case Other = 'other';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Cafe => 'Kafe / kedai kopi',
            self::Restaurant => 'Restoran / rumah makan',
            self::Bakery => 'Toko roti & kue',
            self::Retail => 'Toko retail',
            self::Other => 'Lainnya',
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
