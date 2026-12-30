<?php

namespace App\Enums;

/**
 * Jenis potongan promo.
 */
enum PromoType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Persen',
            self::Fixed => 'Potongan rupiah',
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
