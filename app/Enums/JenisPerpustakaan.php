<?php

namespace App\Enums;

enum JenisPerpustakaan: string
{
    case Umum = 'umum';
    case Sekolah = 'sekolah';
    case Khusus = 'khusus';
    case PerguruanTinggi = 'perguruan_tinggi';

    public function label(): string
    {
        return match ($this) {
            self::Umum => 'Perpustakaan Umum',
            self::Sekolah => 'Perpustakaan Sekolah',
            self::Khusus => 'Perpustakaan Khusus',
            self::PerguruanTinggi => 'Perpustakaan Perguruan Tinggi',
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
