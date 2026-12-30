<?php

namespace App\Enums;

/**
 * Jenis pesanan.
 */
enum OrderType: string
{
    case DineIn = 'dine_in';
    case TakeAway = 'take_away';
    case Delivery = 'delivery';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::DineIn => 'Makan di tempat',
            self::TakeAway => 'Bawa pulang',
            self::Delivery => 'Antar',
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
