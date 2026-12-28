<?php

namespace App\Models;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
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
        'status_kelembagaan',
        'alamat',
        'kecamatan',
        'desa',
        'latitude',
        'longitude',
        'jumlah_pustakawan',
        'jumlah_tenaga_teknis',
        'jumlah_judul_buku',
        'jumlah_eksemplar_buku',
        'jumlah_koleksi_digital',
        'luas_gedung',
        'jumlah_pengunjung_bulanan',
        'status_akreditasi',
        'jam_operasional',
        'dokumen_sk_path',
        'status',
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
            'jenis_perpustakaan' => JenisPerpustakaan::class,
            'status_akreditasi' => StatusAkreditasi::class,
            'status' => StatusVerifikasi::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'luas_gedung' => 'decimal:2',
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

    public function verifikasiLogs(): HasMany
    {
        return $this->hasMany(VerifikasiLog::class)->latest();
    }

    public function scopeForKabupaten(Builder $query, int $kabupatenId): Builder
    {
        return $query->where('kabupaten_id', $kabupatenId);
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isSuperadmin()) {
            return $query;
        }

        if ($user->isAdminKabupaten()) {
            if ($user->kabupaten_id === null) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('kabupaten_id', $user->kabupaten_id);
        }

        return $query->where('user_id', $user->id);
    }

    public function scopeWithStatus(Builder $query, StatusVerifikasi|string $status): Builder
    {
        $value = $status instanceof StatusVerifikasi ? $status->value : $status;

        return $query->where('status', $value);
    }
}
