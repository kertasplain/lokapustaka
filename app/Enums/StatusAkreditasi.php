<?php

namespace App\Enums;

enum StatusAkreditasi: string
{
    case A = 'a';
    case B = 'b';
    case C = 'c';
    case Belum = 'belum';

    public function label(): string
    {
        return match ($this) {
            self::A => 'Terakreditasi A',
            self::B => 'Terakreditasi B',
            self::C => 'Terakreditasi C',
            self::Belum => 'Belum Terakreditasi',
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
