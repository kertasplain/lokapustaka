<?php

namespace App\Models;

use Database\Factories\KunjunganBulananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunjunganBulanan extends Model
{
    /** @use HasFactory<KunjunganBulananFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'perpustakaan_id',
        'user_id',
        'tahun',
        'bulan',
        'jumlah_kunjungan',
        'jumlah_anggota_baru',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'jumlah_kunjungan' => 'integer',
            'jumlah_anggota_baru' => 'integer',
        ];
    }

    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function namaBulan(int $bulan): string
    {
        return match ($bulan) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => (string) $bulan,
        };
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    public static function bulanOptions(): array
    {
        $options = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $options[] = [
                'value' => $bulan,
                'label' => self::namaBulan($bulan),
            ];
        }

        return $options;
    }

    public function periodeLabel(): string
    {
        return self::namaBulan($this->bulan).' '.$this->tahun;
    }
}
