<?php

namespace App\Enums;

/**
 * Status pengajuan langganan.
 */
enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Expired = 'expired';

    /** Label Bahasa Indonesia untuk tampilan. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu konfirmasi',
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Expired => 'Berakhir',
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
