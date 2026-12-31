<?php

namespace App\Models;

use App\Casts\JenisPerpustakaanCast;
use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Services\MasterJenisCacheService;
use Database\Factories\PerpustakaanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Perpustakaan extends Model
{
    /** @use HasFactory<PerpustakaanFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'provinsi_id',
        'kabupaten_id',
        'npp',
        'nama',
        'jenis_perpustakaan',
        'sub_jenis_perpustakaan',
        'lembaga_induk',
        'status_kelembagaan',
        'tahun_berdiri',
        'nama_pengelola',
        'kontak_pengelola',
        'email_pengelola',
        'website',
        'alamat',
        'kecamatan',
        'desa',
        'kode_pos',
        'latitude',
        'longitude',
        'jumlah_pustakawan',
        'jumlah_tenaga_teknis',
        'jumlah_judul_buku',
        'jumlah_eksemplar_buku',
        'jumlah_koleksi_digital',
        'jumlah_anggota',
        'luas_gedung',
        'jumlah_pengunjung_bulanan',
        'status_akreditasi',
        'badge_tpbis',
        'tahun_tpbis',
        'badge_akreditasi',
        'tahun_akreditasi',
        'badge_catatan',
        'badge_updated_at',
        'badge_updated_by',
        'jam_operasional',
        'dokumen_sk_path',
        'status',
        'sumber_data',
        'perpusnas_synced_at',
        'catatan_verifikasi',
        'verified_at',
        'verified_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_perpustakaan' => JenisPerpustakaanCast::class,
            'status_akreditasi' => StatusAkreditasi::class,
            'status' => StatusVerifikasi::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'luas_gedung' => 'decimal:2',
            'tahun_berdiri' => 'integer',
            'jumlah_anggota' => 'integer',
            'badge_tpbis' => 'boolean',
            'tahun_tpbis' => 'integer',
            'badge_akreditasi' => 'boolean',
            'tahun_akreditasi' => 'integer',
            'badge_updated_at' => 'datetime',
            'perpusnas_synced_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class);
    }

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function badgeUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'badge_updated_by');
    }

    public function kunjunganBulanans(): HasMany
    {
        return $this->hasMany(KunjunganBulanan::class)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');
    }

    public function verifikasiLogs(): HasMany
    {
        return $this->hasMany(VerifikasiLog::class)->latest();
    }

    public function jenisCode(): string
    {
        return $this->jenis_perpustakaan instanceof JenisPerpustakaan
            ? $this->jenis_perpustakaan->value
            : (string) ($this->jenis_perpustakaan ?? '');
    }

    /**
     * @param  array<string, string>|null  $labelMap
     */
    public function jenisLabel(?array $labelMap = null): string
    {
        $code = $this->jenisCode();

        if ($code === '') {
            return '-';
        }

        $map = $labelMap ?? app(MasterJenisCacheService::class)->getLabelMap();

        if (array_key_exists($code, $map)) {
            return $map[$code];
        }

        return JenisPerpustakaan::tryFrom($code)?->label()
            ?? str($code)->replace(['_', '-'], ' ')->title()->toString();
    }

    public function syncJumlahPengunjungTerbaru(): void
    {
        $terbaru = $this->kunjunganBulanans()->first();

        if ($terbaru !== null) {
            $this->forceFill([
                'jumlah_pengunjung_bulanan' => $terbaru->jumlah_kunjungan,
            ])->save();
        }
    }

    public function scopeForKabupaten(Builder $query, int $kabupatenId): Builder
    {
        return $query->where('kabupaten_id', $kabupatenId);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperadmin() || $user->isAdminBidangPerpustakaan() || $user->can('perpustakaan.view-any')) {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    public function scopeWithStatus(Builder $query, StatusVerifikasi|string $status): Builder
    {
        $value = $status instanceof StatusVerifikasi ? $status->value : $status;

        return $query->where('status', $value);
    }
}
