<?php

namespace App\Enums;

/**
 * Kategori pengeluaran operasional.
 */
enum ExpenseCategory: string
{
    case Ingredients = 'ingredients';
    case Salary = 'salary';
    case Utilities = 'utilities';
    case Rent = 'rent';
    case Supplies = 'supplies';
    case Marketing = 'marketing';
    case Other = 'other';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Ingredients => 'Bahan baku',
            self::Salary => 'Gaji & upah',
            self::Utilities => 'Listrik, air, internet',
            self::Rent => 'Sewa tempat',
            self::Supplies => 'Perlengkapan',
            self::Marketing => 'Promosi',
            self::Other => 'Lain-lain',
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
