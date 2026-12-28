<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case AdminKabupaten = 'admin_kabupaten';
    case Mitra = 'mitra';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::AdminKabupaten => 'Admin Kabupaten/Kota',
            self::Mitra => 'Mitra Perpustakaan',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
