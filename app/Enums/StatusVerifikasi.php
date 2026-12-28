<?php

namespace App\Enums;

enum StatusVerifikasi: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Revision = 'revision';
    case Verified = 'verified';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Menunggu Verifikasi',
            self::Revision => 'Perlu Revisi',
            self::Verified => 'Terverifikasi',
            self::Suspended => 'Ditangguhkan',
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
