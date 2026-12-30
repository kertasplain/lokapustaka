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
     * @return list<self>
     */
    public static function accreditedCases(): array
    {
        return [self::A, self::B, self::C];
    }

    /**
     * @return list<string>
     */
    public static function accreditedValues(): array
    {
        return [self::A->value, self::B->value, self::C->value];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function accreditedOptions(): array
    {
        return array_map(
            fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            self::accreditedCases(),
        );
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
