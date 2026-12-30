<?php

namespace App\Enums;

/**
 * Metode pembayaran yang diterima kasir.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Qris = 'qris';
    case Transfer = 'transfer';
    case Card = 'card';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer bank',
            self::Card => 'Kartu debit/kredit',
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
