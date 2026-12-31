<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\GowaNotificationLog;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InlisliteLibrarySyncService
{
    public const DEFAULT_MAGELANG_NPP = '3308083E1019857';

    public const DEFAULT_MAGELANG_NAME = 'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG';

    public function __construct(
        private readonly InlisliteSettingService $settings,
        private readonly InlisliteSshClient $sshClient,
        private readonly InlisliteReminderService $reminderService,
        private readonly GowaNotificationService $gowaNotifier,
        private readonly GowaSettingService $gowaSettings,
        private readonly SiteSettingCacheService $siteSettings,
    ) {}

    public function resolveTargetPerpustakaan(?int $overrideId = null): ?Perpustakaan
    {
        if ($overrideId) {
            $found = Perpustakaan::find($overrideId);
            if ($found) {
                return $found;
            }
        }

        $byNpp = Perpustakaan::query()->where('npp', self::DEFAULT_MAGELANG_NPP)->first();
        if ($byNpp) {
            return $byNpp;
        }

        $byName = Perpustakaan::query()
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower(self::DEFAULT_MAGELANG_NAME, 'UTF-8')])
            ->orderBy('id')
            ->first();
        if ($byName) {
            return $byName;
        }

        $configuredId = $this->settings->config()['target_perpustakaan_id'];
        if ($configuredId) {
            return Perpustakaan::find($configuredId);
        }

        return null;
    }

    /**
     * @return array{
     *     ok: bool,
     *     metrics: array<string, int>,
     *     monthly: array<string, array{tahun: int, bulan: int, jumlah_kunjungan: int, jumlah_anggota_baru: int}>,
     *     message: string
     * }
     */
    public function fetchMetricsAndMonthlyStats(): array
    {
        $config = $this->settings->config();

        if (! $config['is_configured']) {
            return [
                'ok' => false,
                'metrics' => [],
                'monthly' => [],
                'message' => 'Pengaturan SSH dan database INLISLite v3.3 belum lengkap.',
            ];
        }

        $now = now('Asia/Jakarta');
        $today = $now->format('Y-m-d');
        $tomorrow = $now->copy()->addDay()->format('Y-m-d');
        $monthStart = $now->copy()->startOfMonth()->format('Y-m-d');
        $yearStart = $now->copy()->startOfYear()->format('Y-m-d');
        $monthsCount = max(1, min(24, (int) $config['sync_months']));
        $historyStart = $now->copy()->startOfMonth()->subMonthsNoOverflow($monthsCount - 1)->format('Y-m-d');

        $metricsSql = implode(' UNION ALL ', [
            "SELECT 'judul_buku', COUNT(*) FROM catalogs",
            "SELECT 'eksemplar_buku', COUNT(*) FROM collections",
            "SELECT 'koleksi_digital', COUNT(*) FROM catalogfiles",
            "SELECT 'total_anggota', COUNT(*) FROM members",
            "SELECT 'kunjungan_anggota_hari_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$today}' AND NULLIF(TRIM(NoAnggota), '') IS NOT NULL",
            "SELECT 'kunjungan_non_anggota_hari_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$today}' AND NULLIF(TRIM(NoAnggota), '') IS NULL",
            "SELECT 'kunjungan_rombongan_hari_ini', COALESCE(SUM(COALESCE(CountPersonel, 0)), 0) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$today}'",
            "SELECT 'jumlah_rombongan_hari_ini', COUNT(*) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$today}'",
            "SELECT 'kunjungan_anggota_bulan_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$monthStart}' AND NULLIF(TRIM(NoAnggota), '') IS NOT NULL",
            "SELECT 'kunjungan_non_anggota_bulan_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$monthStart}' AND NULLIF(TRIM(NoAnggota), '') IS NULL",
            "SELECT 'kunjungan_rombongan_bulan_ini', COALESCE(SUM(COALESCE(CountPersonel, 0)), 0) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$monthStart}'",
            "SELECT 'jumlah_rombongan_bulan_ini', COUNT(*) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$monthStart}'",
            "SELECT 'kunjungan_anggota_tahun_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$yearStart}' AND NULLIF(TRIM(NoAnggota), '') IS NOT NULL",
            "SELECT 'kunjungan_non_anggota_tahun_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$yearStart}' AND NULLIF(TRIM(NoAnggota), '') IS NULL",
            "SELECT 'kunjungan_rombongan_tahun_ini', COALESCE(SUM(COALESCE(CountPersonel, 0)), 0) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$yearStart}'",
            "SELECT 'anggota_baru_bulan_ini', COUNT(*) FROM members WHERE COALESCE(RegisterDate, CreateDate) IS NOT NULL AND DATE(COALESCE(RegisterDate, CreateDate)) >= '{$monthStart}'",
            "SELECT 'peminjaman_aktif', COUNT(*) FROM collectionloanitems WHERE LoanStatus = 'Loan' AND ActualReturn IS NULL",
            "SELECT 'jatuh_tempo_h1', COUNT(*) FROM collectionloanitems WHERE LoanStatus = 'Loan' AND ActualReturn IS NULL AND DATE(DueDate) = '{$tomorrow}'",
            "SELECT 'terlambat', COUNT(*) FROM collectionloanitems WHERE LoanStatus = 'Loan' AND ActualReturn IS NULL AND DATE(DueDate) < '{$today}'",
            "SELECT 'sirkulasi_bulan_ini', COUNT(*) FROM collectionloanitems WHERE LoanDate IS NOT NULL AND DATE(LoanDate) >= '{$monthStart}'",
        ]);

        $metricsRes = $this->sshClient->execute(
            $config,
            $this->reminderService->buildMysqlCommand($config, $metricsSql),
            30,
        );

        if (! $metricsRes['ok']) {
            return [
                'ok' => false,
                'metrics' => [],
                'monthly' => [],
                'message' => $metricsRes['error'] ?? 'Gagal membaca metrik dari database INLISLite v3.3.',
            ];
        }

        $metrics = [
            'judul_buku' => 0,
            'eksemplar_buku' => 0,
            'koleksi_digital' => 0,
            'total_anggota' => 0,
            'kunjungan_anggota_hari_ini' => 0,
            'kunjungan_non_anggota_hari_ini' => 0,
            'kunjungan_perorangan_hari_ini' => 0,
            'kunjungan_rombongan_hari_ini' => 0,
            'jumlah_rombongan_hari_ini' => 0,
            'kunjungan_hari_ini' => 0,
            'kunjungan_anggota_bulan_ini' => 0,
            'kunjungan_non_anggota_bulan_ini' => 0,
            'kunjungan_perorangan_bulan_ini' => 0,
            'kunjungan_rombongan_bulan_ini' => 0,
            'jumlah_rombongan_bulan_ini' => 0,
            'kunjungan_bulan_ini' => 0,
            'kunjungan_anggota_tahun_ini' => 0,
            'kunjungan_non_anggota_tahun_ini' => 0,
            'kunjungan_perorangan_tahun_ini' => 0,
            'kunjungan_rombongan_tahun_ini' => 0,
            'kunjungan_tahun_ini' => 0,
            'anggota_baru_bulan_ini' => 0,
            'peminjaman_aktif' => 0,
            'jatuh_tempo_h1' => 0,
            'terlambat' => 0,
            'sirkulasi_bulan_ini' => 0,
        ];

        $rawKeys = [];
        foreach (preg_split('/\r?\n/', trim($metricsRes['stdout'])) ?: [] as $line) {
            $cols = explode("\t", trim($line));
            if (count($cols) >= 2 && array_key_exists($cols[0], $metrics)) {
                $metrics[$cols[0]] = max(0, (int) $cols[1]);
                $rawKeys[$cols[0]] = true;
            }
        }

        if (isset($rawKeys['kunjungan_anggota_hari_ini']) || isset($rawKeys['kunjungan_non_anggota_hari_ini'])) {
            $metrics['kunjungan_perorangan_hari_ini'] = $metrics['kunjungan_anggota_hari_ini'] + $metrics['kunjungan_non_anggota_hari_ini'];
        }
        if (isset($rawKeys['kunjungan_anggota_bulan_ini']) || isset($rawKeys['kunjungan_non_anggota_bulan_ini'])) {
            $metrics['kunjungan_perorangan_bulan_ini'] = $metrics['kunjungan_anggota_bulan_ini'] + $metrics['kunjungan_non_anggota_bulan_ini'];
        }
        if (isset($rawKeys['kunjungan_anggota_tahun_ini']) || isset($rawKeys['kunjungan_non_anggota_tahun_ini'])) {
            $metrics['kunjungan_perorangan_tahun_ini'] = $metrics['kunjungan_anggota_tahun_ini'] + $metrics['kunjungan_non_anggota_tahun_ini'];
        }

        if (isset($rawKeys['kunjungan_anggota_hari_ini']) || isset($rawKeys['kunjungan_non_anggota_hari_ini']) || isset($rawKeys['kunjungan_perorangan_hari_ini']) || isset($rawKeys['kunjungan_rombongan_hari_ini'])) {
            $metrics['kunjungan_hari_ini'] = $metrics['kunjungan_perorangan_hari_ini'] + $metrics['kunjungan_rombongan_hari_ini'];
        }
        if (isset($rawKeys['kunjungan_anggota_bulan_ini']) || isset($rawKeys['kunjungan_non_anggota_bulan_ini']) || isset($rawKeys['kunjungan_perorangan_bulan_ini']) || isset($rawKeys['kunjungan_rombongan_bulan_ini'])) {
            $metrics['kunjungan_bulan_ini'] = $metrics['kunjungan_perorangan_bulan_ini'] + $metrics['kunjungan_rombongan_bulan_ini'];
        }
        if (isset($rawKeys['kunjungan_anggota_tahun_ini']) || isset($rawKeys['kunjungan_non_anggota_tahun_ini']) || isset($rawKeys['kunjungan_perorangan_tahun_ini']) || isset($rawKeys['kunjungan_rombongan_tahun_ini'])) {
            $metrics['kunjungan_tahun_ini'] = $metrics['kunjungan_perorangan_tahun_ini'] + $metrics['kunjungan_rombongan_tahun_ini'];
        }

        $monthlySql = implode(' UNION ALL ', [
            "SELECT 'member_visit', YEAR(CreateDate), MONTH(CreateDate), COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$historyStart}' AND NULLIF(TRIM(NoAnggota), '') IS NOT NULL GROUP BY YEAR(CreateDate), MONTH(CreateDate)",
            "SELECT 'non_member_visit', YEAR(CreateDate), MONTH(CreateDate), COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$historyStart}' AND NULLIF(TRIM(NoAnggota), '') IS NULL GROUP BY YEAR(CreateDate), MONTH(CreateDate)",
            "SELECT 'group_visit', YEAR(CreateDate), MONTH(CreateDate), COALESCE(SUM(COALESCE(CountPersonel, 0)), 0) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) >= '{$historyStart}' GROUP BY YEAR(CreateDate), MONTH(CreateDate)",
            "SELECT 'member', YEAR(COALESCE(RegisterDate, CreateDate)), MONTH(COALESCE(RegisterDate, CreateDate)), COUNT(*) FROM members WHERE COALESCE(RegisterDate, CreateDate) IS NOT NULL AND DATE(COALESCE(RegisterDate, CreateDate)) >= '{$historyStart}' GROUP BY YEAR(COALESCE(RegisterDate, CreateDate)), MONTH(COALESCE(RegisterDate, CreateDate))",
        ]);

        $monthlyRes = $this->sshClient->execute(
            $config,
            $this->reminderService->buildMysqlCommand($config, $monthlySql),
            30,
        );

        if (! $monthlyRes['ok']) {
            return [
                'ok' => false,
                'metrics' => $metrics,
                'monthly' => [],
                'message' => $monthlyRes['error'] ?? 'Gagal membaca rekap bulanan dari database INLISLite v3.3.',
            ];
        }

        $monthly = [];
        foreach (preg_split('/\r?\n/', trim($monthlyRes['stdout'])) ?: [] as $line) {
            $cols = explode("\t", trim($line));
            if (count($cols) < 4) {
                continue;
            }

            $kind = trim($cols[0]);
            $tahun = (int) $cols[1];
            $bulan = (int) $cols[2];
            $jumlah = max(0, (int) $cols[3]);

            if ($tahun < 2000 || $bulan < 1 || $bulan > 12) {
                continue;
            }

            $key = sprintf('%04d-%02d', $tahun, $bulan);
            if (! isset($monthly[$key])) {
                $monthly[$key] = [
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'jumlah_kunjungan' => 0,
                    'jumlah_anggota_baru' => 0,
                ];
            }

            if (in_array($kind, ['visit', 'member_visit', 'non_member_visit', 'group_visit'], true)) {
                $monthly[$key]['jumlah_kunjungan'] += $jumlah;
            } elseif ($kind === 'member') {
                $monthly[$key]['jumlah_anggota_baru'] = $jumlah;
            }
        }

        $currentKey = sprintf('%04d-%02d', (int) $now->year, (int) $now->month);
        $monthly[$currentKey] = [
            'tahun' => (int) $now->year,
            'bulan' => (int) $now->month,
            'jumlah_kunjungan' => $metrics['kunjungan_bulan_ini'],
            'jumlah_anggota_baru' => $metrics['anggota_baru_bulan_ini'],
        ];

        ksort($monthly);

        return [
            'ok' => true,
            'metrics' => $metrics,
            'monthly' => $monthly,
            'message' => 'Data metrik dan rekap bulanan INLISLite v3.3 berhasil dibaca.',
        ];
    }

    /**
     * @return array{ok: bool, summary: array<string, mixed>, message: string}
     */
    public function syncLibraryData(?User $actor = null, ?int $targetPerpustakaanId = null): array
    {
        $perpustakaan = $this->resolveTargetPerpustakaan($targetPerpustakaanId);

        if (! $perpustakaan) {
            return [
                'ok' => false,
                'summary' => [],
                'message' => 'Data '.self::DEFAULT_MAGELANG_NAME.' (NPP '.self::DEFAULT_MAGELANG_NPP.') tidak ditemukan di database SITEMO.',
            ];
        }

        $fetched = $this->fetchMetricsAndMonthlyStats();
        if (! $fetched['ok']) {
            return [
                'ok' => false,
                'summary' => [],
                'message' => $fetched['message'],
            ];
        }

        $metrics = $fetched['metrics'];
        $monthly = $fetched['monthly'];
        $syncedMonths = count($monthly);
        $recorderId = $actor?->id ?? $perpustakaan->user_id ?? User::query()->orderBy('id')->value('id');

        DB::transaction(function () use ($perpustakaan, $metrics, $monthly, $recorderId): void {
            $perpustakaan->update([
                'jumlah_judul_buku' => $metrics['judul_buku'],
                'jumlah_eksemplar_buku' => $metrics['eksemplar_buku'],
                'jumlah_koleksi_digital' => $metrics['koleksi_digital'],
                'jumlah_anggota' => $metrics['total_anggota'],
                'jumlah_pengunjung_bulanan' => $metrics['kunjungan_bulan_ini'],
            ]);

            foreach ($monthly as $row) {
                KunjunganBulanan::updateOrCreate(
                    [
                        'perpustakaan_id' => $perpustakaan->id,
                        'tahun' => $row['tahun'],
                        'bulan' => $row['bulan'],
                    ],
                    [
                        'user_id' => $recorderId,
                        'jumlah_kunjungan' => $row['jumlah_kunjungan'],
                        'jumlah_anggota_baru' => $row['jumlah_anggota_baru'],
                        'catatan' => 'SINKRONISASI OTOMATIS INLISLITE V3.3',
                    ],
                );
            }
        });

        Cache::forget('stats:global');
        Cache::forget('stats:public');
        Cache::forget('stats:bidang');
        Cache::forget('stats:rekap-magelang');

        $summary = [
            ...$metrics,
            'bulan_disinkronkan' => $syncedMonths,
            'perpustakaan_id' => $perpustakaan->id,
            'perpustakaan_nama' => $perpustakaan->nama,
            'perpustakaan_npp' => $perpustakaan->npp,
        ];

        $this->settings->saveSyncSnapshot($summary);

        return [
            'ok' => true,
            'summary' => $summary,
            'message' => sprintf(
                'Sinkronisasi %s berhasil! Judul: %s, Eksemplar: %s, Digital: %s, Anggota: %s, Kunjungan bulan ini: %s (%d bulan rekap diperbarui).',
                $perpustakaan->nama,
                number_format($metrics['judul_buku'], 0, ',', '.'),
                number_format($metrics['eksemplar_buku'], 0, ',', '.'),
                number_format($metrics['koleksi_digital'], 0, ',', '.'),
                number_format($metrics['total_anggota'], 0, ',', '.'),
                number_format($metrics['kunjungan_bulan_ini'], 0, ',', '.'),
                $syncedMonths,
            ),
        ];
    }

    /**
     * @return array{ok: bool, date: string, metrics: array<string, int>, message: string}
     */
    public function fetchDailyReportMetrics(?Carbon $date = null): array
    {
        $config = $this->settings->config();
        $target = ($date ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dateStr = $target->format('Y-m-d');

        if (! $config['is_configured']) {
            return [
                'ok' => false,
                'date' => $dateStr,
                'metrics' => [],
                'message' => 'Pengaturan SSH dan database INLISLite v3.3 belum lengkap.',
            ];
        }

        $sql = implode(' UNION ALL ', [
            "SELECT 'kunjungan_anggota_hari_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$dateStr}' AND NULLIF(TRIM(NoAnggota), '') IS NOT NULL",
            "SELECT 'kunjungan_non_anggota_hari_ini', COUNT(*) FROM memberguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$dateStr}' AND NULLIF(TRIM(NoAnggota), '') IS NULL",
            "SELECT 'kunjungan_rombongan_hari_ini', COALESCE(SUM(COALESCE(CountPersonel, 0)), 0) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$dateStr}'",
            "SELECT 'jumlah_rombongan_hari_ini', COUNT(*) FROM groupguesses WHERE CreateDate IS NOT NULL AND DATE(CreateDate) = '{$dateStr}'",
            "SELECT 'peminjaman_hari_ini', COUNT(*) FROM collectionloanitems WHERE LoanDate IS NOT NULL AND DATE(LoanDate) = '{$dateStr}'",
            "SELECT 'peminjam_hari_ini', COUNT(DISTINCT Member_id) FROM collectionloanitems WHERE LoanDate IS NOT NULL AND DATE(LoanDate) = '{$dateStr}'",
            "SELECT 'pendaftar_hari_ini', COUNT(*) FROM members WHERE COALESCE(RegisterDate, CreateDate) IS NOT NULL AND DATE(COALESCE(RegisterDate, CreateDate)) = '{$dateStr}'",
        ]);

        $res = $this->sshClient->execute(
            $config,
            $this->reminderService->buildMysqlCommand($config, $sql),
            20,
        );

        if (! $res['ok']) {
            return [
                'ok' => false,
                'date' => $dateStr,
                'metrics' => [],
                'message' => $res['error'] ?? 'Gagal membaca laporan harian dari database INLISLite v3.3.',
            ];
        }

        $metrics = [
            'kunjungan_anggota_hari_ini' => 0,
            'kunjungan_non_anggota_hari_ini' => 0,
            'kunjungan_perorangan_hari_ini' => 0,
            'kunjungan_rombongan_hari_ini' => 0,
            'jumlah_rombongan_hari_ini' => 0,
            'kunjungan_hari_ini' => 0,
            'peminjaman_hari_ini' => 0,
            'peminjam_hari_ini' => 0,
            'pendaftar_hari_ini' => 0,
            'pendaftar_mitra_hari_ini' => 0,
        ];

        $rawKeys = [];
        foreach (preg_split('/\r?\n/', trim($res['stdout'])) ?: [] as $line) {
            $cols = explode("\t", trim($line));
            if (count($cols) >= 2 && array_key_exists($cols[0], $metrics)) {
                $metrics[$cols[0]] = max(0, (int) $cols[1]);
                $rawKeys[$cols[0]] = true;
            }
        }

        if (isset($rawKeys['kunjungan_anggota_hari_ini']) || isset($rawKeys['kunjungan_non_anggota_hari_ini'])) {
            $metrics['kunjungan_perorangan_hari_ini'] = $metrics['kunjungan_anggota_hari_ini'] + $metrics['kunjungan_non_anggota_hari_ini'];
        }

        $metrics['kunjungan_hari_ini'] = $metrics['kunjungan_perorangan_hari_ini'] + $metrics['kunjungan_rombongan_hari_ini'];
        $metrics['pendaftar_mitra_hari_ini'] = User::query()
            ->where('role', UserRole::Mitra->value)
            ->whereDate('created_at', $dateStr)
            ->count();

        return [
            'ok' => true,
            'date' => $dateStr,
            'metrics' => $metrics,
            'message' => 'Data laporan harian berhasil dibaca.',
        ];
    }

    /**
     * @param  array<string, int>  $metrics
     */
    public function formatDailyReportMessage(array $metrics, string $dateStr): string
    {
        $config = $this->settings->config();
        $site = $this->siteSettings->all();
        $formattedDate = Carbon::createFromFormat('Y-m-d', $dateStr)->format('d/m/Y');

        return strtr($config['daily_report_template'], [
            '{nama_instansi}' => (string) ($site['instansi_nama'] ?? 'DISPUSPA KABUPATEN MAGELANG'),
            '{tanggal}' => $formattedDate,
            '{jam_laporan}' => $config['daily_report_time'],
            '{kunjungan_hari_ini}' => number_format((int) ($metrics['kunjungan_hari_ini'] ?? 0), 0, ',', '.'),
            '{kunjungan_anggota_hari_ini}' => number_format((int) ($metrics['kunjungan_anggota_hari_ini'] ?? 0), 0, ',', '.'),
            '{kunjungan_non_anggota_hari_ini}' => number_format((int) ($metrics['kunjungan_non_anggota_hari_ini'] ?? 0), 0, ',', '.'),
            '{kunjungan_perorangan_hari_ini}' => number_format((int) ($metrics['kunjungan_perorangan_hari_ini'] ?? 0), 0, ',', '.'),
            '{kunjungan_rombongan_hari_ini}' => number_format((int) ($metrics['kunjungan_rombongan_hari_ini'] ?? 0), 0, ',', '.'),
            '{jumlah_rombongan_hari_ini}' => number_format((int) ($metrics['jumlah_rombongan_hari_ini'] ?? 0), 0, ',', '.'),
            '{peminjaman_hari_ini}' => number_format((int) ($metrics['peminjaman_hari_ini'] ?? 0), 0, ',', '.'),
            '{peminjam_hari_ini}' => number_format((int) ($metrics['peminjam_hari_ini'] ?? 0), 0, ',', '.'),
            '{pendaftar_hari_ini}' => number_format((int) ($metrics['pendaftar_hari_ini'] ?? 0), 0, ',', '.'),
            '{pendaftar_mitra_hari_ini}' => number_format((int) ($metrics['pendaftar_mitra_hari_ini'] ?? 0), 0, ',', '.'),
        ]);
    }

    /**
     * @return array{ok: bool, skipped: bool, date: string, sent: int, failed: int, message: string}
     */
    public function sendDailyReportToAdminBidang(?Carbon $date = null, bool $force = false, ?User $triggeredBy = null): array
    {
        $config = $this->settings->config();
        $gowaConfig = $this->gowaSettings->config();
        $target = ($date ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dateStr = $target->format('Y-m-d');

        if (! $force && $config['daily_report_last_sent_date'] === $dateStr) {
            return [
                'ok' => true,
                'skipped' => true,
                'date' => $dateStr,
                'sent' => 0,
                'failed' => 0,
                'message' => "Laporan harian {$dateStr} sudah pernah dikirim ke Admin Bidang.",
            ];
        }

        if (! $force && Schema::hasTable('gowa_notification_logs')) {
            $alreadyAttemptedToday = GowaNotificationLog::query()
                ->where('notification_type', GowaNotificationLog::TYPE_DAILY_REPORT)
                ->where('recipient_name', 'Admin Bidang (Laporan '.$dateStr.')')
                ->exists();

            if ($alreadyAttemptedToday) {
                return [
                    'ok' => true,
                    'skipped' => true,
                    'date' => $dateStr,
                    'sent' => 0,
                    'failed' => 0,
                    'message' => "Laporan harian {$dateStr} sudah pernah dicoba dikirim hari ini (tidak diulang otomatis).",
                ];
            }
        }

        if ($gowaConfig['base_url'] === '') {
            return [
                'ok' => false,
                'skipped' => false,
                'date' => $dateStr,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Server GOWA belum dikonfigurasi. Atur Base URL di menu Notifikasi WhatsApp (GOWA).',
            ];
        }

        $recipients = $this->gowaNotifier->parseRecipients($gowaConfig['admin_bidang_phones']);
        if ($recipients === []) {
            return [
                'ok' => false,
                'skipped' => false,
                'date' => $dateStr,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Nomor WhatsApp / ID grup Admin Bidang belum diisi di menu Notifikasi WhatsApp (GOWA).',
            ];
        }

        $fetched = $this->fetchDailyReportMetrics($target);
        if (! $fetched['ok']) {
            return [
                'ok' => false,
                'skipped' => false,
                'date' => $dateStr,
                'sent' => 0,
                'failed' => 0,
                'message' => $fetched['message'],
            ];
        }

        @set_time_limit(0);

        $message = $this->formatDailyReportMessage($fetched['metrics'], $dateStr);
        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            $res = $this->gowaNotifier->sendMessage($recipient, $message, [
                'notification_type' => GowaNotificationLog::TYPE_DAILY_REPORT,
                'recipient_name' => 'Admin Bidang (Laporan '.$dateStr.')',
                'triggered_by' => $triggeredBy?->id,
                'trigger_source' => $triggeredBy
                    ? GowaNotificationLog::SOURCE_MANUAL
                    : GowaNotificationLog::SOURCE_SCHEDULED,
            ]);

            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        if ($sent > 0) {
            $this->settings->markDailyReportSent($dateStr);
        }

        return [
            'ok' => $sent > 0,
            'skipped' => false,
            'date' => $dateStr,
            'sent' => $sent,
            'failed' => $failed,
            'message' => "Laporan harian {$dateStr} selesai dikirim ke Admin Bidang. Terkirim: {$sent}, Gagal: {$failed}.",
        ];
    }
}
