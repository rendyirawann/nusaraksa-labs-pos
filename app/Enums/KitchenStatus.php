<?php

namespace App\Enums;

/**
 * Status item di layar dapur.
 */
enum KitchenStatus: string
{
    case Queued = 'queued';
    case Cooking = 'cooking';
    case Ready = 'ready';
    case Served = 'served';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antre',
            self::Cooking => 'Dimasak',
            self::Ready => 'Siap',
            self::Served => 'Disajikan',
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
