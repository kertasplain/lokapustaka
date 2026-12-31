<?php

namespace App\Services;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\CalendarEvent;
use App\Models\Desa;
use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\InlisliteReminderLog;
use App\Models\Kecamatan;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardRingkasService
{
    public const REKAP_CACHE_KEY = 'stats:rekap-magelang';

    public function __construct(
        private readonly InlisliteSettingService $inlisliteSettings,
        private readonly InlisliteLibrarySyncService $inlisliteSync,
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getInlisliteSummary(): array
    {
        $now = now('Asia/Jakarta');
        $today = $now->toDateString();
        $periode = $now->copy()->locale('id')->translatedFormat('F Y');
        $config = $this->inlisliteSettings->config();
        $snapshot = is_array($config['last_sync_summary']) ? $config['last_sync_summary'] : null;
        $target = $this->inlisliteSync->resolveTargetPerpustakaan();

        $fallbackKunjunganBulanIni = 0;
        if ($target) {
            $fallbackKunjunganBulanIni = (int) (KunjunganBulanan::query()
                ->where('perpustakaan_id', $target->id)
                ->where('tahun', (int) $now->year)
                ->where('bulan', (int) $now->month)
                ->value('jumlah_kunjungan') ?? $target->jumlah_pengunjung_bulanan ?? 0);
        }

        $reminderSentToday = InlisliteReminderLog::query()
            ->where('status', InlisliteReminderLog::STATUS_SENT)
            ->whereDate('sent_at', $today)
            ->count();
        $reminderFailedToday = InlisliteReminderLog::query()
            ->where('status', InlisliteReminderLog::STATUS_FAILED)
            ->whereDate('created_at', $today)
            ->count();

        return [
            'has_sync_data' => $snapshot !== null || $target !== null,
            'is_configured' => (bool) $config['is_configured'],
            'sync_enabled' => (bool) $config['sync_enabled'],
            'perpustakaan_nama' => (string) ($snapshot['perpustakaan_nama'] ?? $target?->nama ?? InlisliteLibrarySyncService::DEFAULT_MAGELANG_NAME),
            'perpustakaan_npp' => (string) ($snapshot['perpustakaan_npp'] ?? $target?->npp ?? InlisliteLibrarySyncService::DEFAULT_MAGELANG_NPP),
            'last_synced_at' => (string) ($config['last_synced_at'] ?? ''),
            'daily_report_time' => (string) ($config['daily_report_time'] ?? '15:30'),
            'daily_report_last_sent_at' => (string) ($config['daily_report_last_sent_at'] ?? ''),
            'periode_bulan_ini' => $periode,
            'judul_buku' => (int) ($snapshot['judul_buku'] ?? $target?->jumlah_judul_buku ?? 0),
            'eksemplar_buku' => (int) ($snapshot['eksemplar_buku'] ?? $target?->jumlah_eksemplar_buku ?? 0),
            'koleksi_digital' => (int) ($snapshot['koleksi_digital'] ?? $target?->jumlah_koleksi_digital ?? 0),
            'total_anggota' => (int) ($snapshot['total_anggota'] ?? $target?->jumlah_anggota ?? 0),
            'anggota_baru_bulan_ini' => (int) ($snapshot['anggota_baru_bulan_ini'] ?? 0),
            'kunjungan_hari_ini' => (int) ($snapshot['kunjungan_hari_ini'] ?? 0),
            'kunjungan_anggota_hari_ini' => (int) ($snapshot['kunjungan_anggota_hari_ini'] ?? 0),
            'kunjungan_non_anggota_hari_ini' => (int) ($snapshot['kunjungan_non_anggota_hari_ini'] ?? 0),
            'kunjungan_perorangan_hari_ini' => (int) ($snapshot['kunjungan_perorangan_hari_ini'] ?? 0),
            'kunjungan_rombongan_hari_ini' => (int) ($snapshot['kunjungan_rombongan_hari_ini'] ?? 0),
            'jumlah_rombongan_hari_ini' => (int) ($snapshot['jumlah_rombongan_hari_ini'] ?? 0),
            'kunjungan_bulan_ini' => (int) ($snapshot['kunjungan_bulan_ini'] ?? $fallbackKunjunganBulanIni),
            'kunjungan_anggota_bulan_ini' => (int) ($snapshot['kunjungan_anggota_bulan_ini'] ?? 0),
            'kunjungan_non_anggota_bulan_ini' => (int) ($snapshot['kunjungan_non_anggota_bulan_ini'] ?? 0),
            'kunjungan_perorangan_bulan_ini' => (int) ($snapshot['kunjungan_perorangan_bulan_ini'] ?? 0),
            'kunjungan_rombongan_bulan_ini' => (int) ($snapshot['kunjungan_rombongan_bulan_ini'] ?? 0),
            'jumlah_rombongan_bulan_ini' => (int) ($snapshot['jumlah_rombongan_bulan_ini'] ?? 0),
            'kunjungan_tahun_ini' => (int) ($snapshot['kunjungan_tahun_ini'] ?? 0),
            'kunjungan_anggota_tahun_ini' => (int) ($snapshot['kunjungan_anggota_tahun_ini'] ?? 0),
            'kunjungan_non_anggota_tahun_ini' => (int) ($snapshot['kunjungan_non_anggota_tahun_ini'] ?? 0),
            'kunjungan_rombongan_tahun_ini' => (int) ($snapshot['kunjungan_rombongan_tahun_ini'] ?? 0),
            'peminjaman_aktif' => (int) ($snapshot['peminjaman_aktif'] ?? 0),
            'jatuh_tempo_h1' => (int) ($snapshot['jatuh_tempo_h1'] ?? 0),
            'terlambat' => (int) ($snapshot['terlambat'] ?? 0),
            'sirkulasi_bulan_ini' => (int) ($snapshot['sirkulasi_bulan_ini'] ?? 0),
            'reminder_sent_today' => $reminderSentToday,
            'reminder_failed_today' => $reminderFailedToday,
            'invalid_whatsapp_pending' => InlisliteInvalidWhatsappMember::pending()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRekapMagelang(): array
    {
        /** @var array<string, mixed> $rekap */
        $rekap = Cache::remember(self::REKAP_CACHE_KEY, now()->addMinutes(10), function (): array {
            $now = now('Asia/Jakarta');

            $countsByJenis = Perpustakaan::query()
                ->select('jenis_perpustakaan', DB::raw('COUNT(*) as total'))
                ->groupBy('jenis_perpustakaan')
                ->pluck('total', 'jenis_perpustakaan');

            $perJenis = array_map(
                fn (array $opt): array => [
                    'value' => $opt['value'],
                    'label' => $opt['label'],
                    'total' => (int) ($countsByJenis->get($opt['value']) ?? 0),
                ],
                $this->jenisCache->getAllOptions(),
            );

            $topKecamatan = Perpustakaan::query()
                ->select('kecamatan', DB::raw('COUNT(*) as total'))
                ->whereNotNull('kecamatan')
                ->groupBy('kecamatan')
                ->orderByDesc('total')
                ->orderBy('kecamatan')
                ->limit(5)
                ->get()
                ->map(fn ($row): array => [
                    'nama' => (string) $row->kecamatan,
                    'total' => (int) $row->total,
                ])
                ->all();

            $akreditasiCounts = Perpustakaan::query()
                ->where('badge_akreditasi', true)
                ->select('status_akreditasi', DB::raw('COUNT(*) as total'))
                ->groupBy('status_akreditasi')
                ->pluck('total', 'status_akreditasi');

            $totalKunjunganBulanIni = (int) KunjunganBulanan::query()
                ->where('tahun', (int) $now->year)
                ->where('bulan', (int) $now->month)
                ->sum('jumlah_kunjungan');

            return [
                'total' => Perpustakaan::query()->count(),
                'verified' => Perpustakaan::query()->withStatus(StatusVerifikasi::Verified)->count(),
                'pending' => Perpustakaan::query()->withStatus(StatusVerifikasi::Pending)->count(),
                'revision' => Perpustakaan::query()->withStatus(StatusVerifikasi::Revision)->count(),
                'draft' => Perpustakaan::query()->withStatus(StatusVerifikasi::Draft)->count(),
                'suspended' => Perpustakaan::query()->withStatus(StatusVerifikasi::Suspended)->count(),
                'total_judul_buku' => (int) Perpustakaan::query()->sum('jumlah_judul_buku'),
                'total_eksemplar_buku' => (int) Perpustakaan::query()->sum('jumlah_eksemplar_buku'),
                'total_koleksi_digital' => (int) Perpustakaan::query()->sum('jumlah_koleksi_digital'),
                'total_anggota' => (int) Perpustakaan::query()->sum('jumlah_anggota'),
                'total_kunjungan_bulan_ini' => $totalKunjunganBulanIni,
                'periode_bulan_ini' => $now->copy()->locale('id')->translatedFormat('F Y'),
                'total_tpbis' => Perpustakaan::query()->where('badge_tpbis', true)->count(),
                'total_akreditasi' => Perpustakaan::query()->where('badge_akreditasi', true)->count(),
                'akreditasi_a' => (int) ($akreditasiCounts->get(StatusAkreditasi::A->value) ?? 0),
                'akreditasi_b' => (int) ($akreditasiCounts->get(StatusAkreditasi::B->value) ?? 0),
                'akreditasi_c' => (int) ($akreditasiCounts->get(StatusAkreditasi::C->value) ?? 0),
                'total_kecamatan' => Kecamatan::query()->count(),
                'total_desa' => Desa::query()->count(),
                'per_jenis' => $perJenis,
                'top_kecamatan' => $topKecamatan,
            ];
        });

        return $rekap;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEventSummary(): array
    {
        $now = now(CalendarEvent::TIMEZONE);

        $nextEvents = CalendarEvent::query()
            ->published()
            ->upcoming($now)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->limit(4)
            ->get()
            ->map(fn (CalendarEvent $event): array => [
                'id' => $event->id,
                'judul' => $event->judul,
                'kategori' => $event->kategori,
                'lokasi' => $event->lokasi,
                'tanggal_label' => $event->formatTanggalLabel(),
                'waktu_label' => $event->formatWaktuLabel(),
                'status_waktu' => $event->statusWaktu($now),
            ])
            ->values()
            ->all();

        return [
            'total' => CalendarEvent::query()->count(),
            'upcoming' => CalendarEvent::query()->published()->upcoming($now)->count(),
            'month_count' => CalendarEvent::query()->inMonth((int) $now->year, (int) $now->month)->count(),
            'next_events' => $nextEvents,
        ];
    }

    public function forgetCache(): void
    {
        Cache::forget(self::REKAP_CACHE_KEY);
    }
}
