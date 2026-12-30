<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case AdminBidangPerpustakaan = 'admin_bidang_perpustakaan';
    case Pustakawan = 'pustakawan';
    case Mitra = 'mitra';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::AdminBidangPerpustakaan => 'Admin Bidang Perpustakaan',
            self::Pustakawan => 'Pustakawan',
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
