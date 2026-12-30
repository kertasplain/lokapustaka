<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class CalendarEvent extends Model
{
    use HasFactory;

    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * @var list<string>
     */
    public const KATEGORI_OPTIONS = [
        'LITERASI',
        'PELATIHAN',
        'LOMBA',
        'KUNJUNGAN',
        'PAMERAN',
        'RAPAT',
        'LAINNYA',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'judul',
        'kategori',
        'deskripsi',
        'lokasi',
        'penyelenggara',
        'tanggal_mulai',
        'tanggal_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'is_published',
        'created_by',
        'updated_by',
        'notified_created_at',
        'notified_upcoming_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'is_published' => 'boolean',
            'notified_created_at' => 'datetime',
            'notified_upcoming_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeUpcoming(Builder $query, ?Carbon $from = null): Builder
    {
        $date = ($from ?? now(self::TIMEZONE))->copy()->setTimezone(self::TIMEZONE)->toDateString();

        return $query->where(function (Builder $subQuery) use ($date): void {
            $subQuery->whereDate('tanggal_mulai', '>=', $date)
                ->orWhereDate('tanggal_selesai', '>=', $date);
        });
    }

    public function scopeInMonth(Builder $query, int $year, int $month): Builder
    {
        $monthStart = Carbon::create($year, $month, 1, 0, 0, 0, self::TIMEZONE)->toDateString();
        $monthEnd = Carbon::create($year, $month, 1, 0, 0, 0, self::TIMEZONE)->endOfMonth()->toDateString();

        return $query->where(function (Builder $subQuery) use ($monthStart, $monthEnd): void {
            $subQuery->whereBetween('tanggal_mulai', [$monthStart, $monthEnd])
                ->orWhereBetween('tanggal_selesai', [$monthStart, $monthEnd])
                ->orWhere(function (Builder $spanQuery) use ($monthStart, $monthEnd): void {
                    $spanQuery->whereDate('tanggal_mulai', '<', $monthStart)
                        ->whereDate('tanggal_selesai', '>', $monthEnd);
                });
        });
    }

    public function effectiveEndDate(): Carbon
    {
        $end = $this->tanggal_selesai ?? $this->tanggal_mulai;

        return Carbon::parse($end->toDateString(), self::TIMEZONE)->startOfDay();
    }

    public function startDateWib(): Carbon
    {
        return Carbon::parse($this->tanggal_mulai->toDateString(), self::TIMEZONE)->startOfDay();
    }

    public function isUpcoming(?Carbon $now = null): bool
    {
        $today = ($now ?? now(self::TIMEZONE))->copy()->setTimezone(self::TIMEZONE)->startOfDay();

        return $this->effectiveEndDate()->greaterThanOrEqualTo($today);
    }

    public function statusWaktu(?Carbon $now = null): string
    {
        $today = ($now ?? now(self::TIMEZONE))->copy()->setTimezone(self::TIMEZONE)->startOfDay();
        $start = $this->startDateWib();
        $end = $this->effectiveEndDate();

        if ($end->lessThan($today)) {
            return 'selesai';
        }

        if ($start->lessThanOrEqualTo($today) && $end->greaterThanOrEqualTo($today)) {
            return 'berlangsung';
        }

        return 'akan_datang';
    }

    public function formatTanggalLabel(): string
    {
        $start = $this->startDateWib()->locale('id');
        $end = $this->effectiveEndDate()->locale('id');

        if ($start->equalTo($end)) {
            return $start->translatedFormat('d F Y');
        }

        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->translatedFormat('d').' - '.$end->translatedFormat('d F Y');
        }

        return $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y');
    }

    public function formatWaktuLabel(): string
    {
        if ($this->waktu_mulai && $this->waktu_selesai) {
            return "{$this->waktu_mulai} - {$this->waktu_selesai} WIB";
        }

        if ($this->waktu_mulai) {
            return "{$this->waktu_mulai} WIB - Selesai";
        }

        return 'Sepanjang hari';
    }

    /**
     * @return array<string, mixed>
     */
    public function toDisplayArray(?Carbon $now = null): array
    {
        $statusWaktu = $this->statusWaktu($now);

        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'kategori' => $this->kategori,
            'deskripsi' => $this->deskripsi,
            'lokasi' => $this->lokasi,
            'penyelenggara' => $this->penyelenggara,
            'tanggal_mulai' => $this->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'tanggal_label' => $this->formatTanggalLabel(),
            'waktu_mulai' => $this->waktu_mulai,
            'waktu_selesai' => $this->waktu_selesai,
            'waktu_label' => $this->formatWaktuLabel(),
            'is_published' => (bool) $this->is_published,
            'is_upcoming' => $this->isUpcoming($now),
            'status_waktu' => $statusWaktu,
            'creator_name' => $this->relationLoaded('creator') ? ($this->creator?->name ?? '-') : '-',
            'notified_created_at' => $this->notified_created_at?->copy()->setTimezone(self::TIMEZONE)->format('d M Y H:i').($this->notified_created_at ? ' WIB' : ''),
            'notified_upcoming_at' => $this->notified_upcoming_at?->copy()->setTimezone(self::TIMEZONE)->format('d M Y H:i').($this->notified_upcoming_at ? ' WIB' : ''),
        ];
    }
}
