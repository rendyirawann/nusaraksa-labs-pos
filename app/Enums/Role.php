<?php

namespace App\Enums;

/**
 * Peran pengguna. Superadmin adalah pengelola platform (tanpa tenant);
 * peran lain selalu terikat ke satu tenant.
 */
enum Role: string
{
    case Superadmin = 'Superadmin';
    case Owner = 'owner';
    case Admin = 'admin';
    case Cashier = 'kasir';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Owner => 'Pemilik',
            self::Admin => 'Admin toko',
            self::Cashier => 'Kasir',
            self::Kitchen => 'Dapur',
        };
    }

    /**
     * Peran yang boleh diberikan pemilik toko kepada stafnya.
     *
     * @return list<self>
     */
    public static function staffRoles(): array
    {
        return [self::Admin, self::Cashier, self::Kitchen];
    }

    /** @return array<string, string> */
    public static function staffOptions(): array
    {
        $options = [];

        foreach (self::staffRoles() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
