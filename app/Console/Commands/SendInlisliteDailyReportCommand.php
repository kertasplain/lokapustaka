<?php

namespace App\Console\Commands;

use App\Services\IndonesianHolidayService;
use App\Services\InlisliteLibrarySyncService;
use App\Services\InlisliteSettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendInlisliteDailyReportCommand extends Command
{
    protected $signature = 'inlislite:send-daily-report
        {--date= : Tanggal laporan YYYY-MM-DD}
        {--force : Kirim ulang meski hari ini sudah terkirim}
        {--scheduled : Mode terjadwal (hanya jalan jika aktif dan sesuai jam kirim WIB)}';

    protected $description = 'Mengirim laporan harian kunjungan, peminjaman, dan pendaftar hari ini ke Admin Bidang via GOWA.';

    public function handle(
        InlisliteSettingService $settings,
        InlisliteLibrarySyncService $syncService,
        IndonesianHolidayService $holidays,
    ): int {
        $config = $settings->config();
        $now = now('Asia/Jakarta');

        if ($this->option('scheduled')) {
            if (! $config['daily_report_enabled']) {
                return self::SUCCESS;
            }

            if (! $this->option('force') && $holidays->shouldSkipScheduledNotifications($now)) {
                $holidayName = $holidays->getHolidayName($now) ?? 'Hari Libur Nasional';
                $this->info("Hari libur nasional ({$now->format('Y-m-d')} — {$holidayName}): pengiriman otomatis laporan harian dilewati.");

                return self::SUCCESS;
            }

            if ($now->format('H:i') !== $config['daily_report_time']) {
                return self::SUCCESS;
            }

            if ($config['daily_report_last_sent_date'] === $now->format('Y-m-d')) {
                return self::SUCCESS;
            }
        }

        $dateOption = trim((string) ($this->option('date') ?? ''));
        $targetDate = null;

        if ($dateOption !== '') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateOption) !== 1) {
                $this->error('Format --date harus YYYY-MM-DD.');

                return self::FAILURE;
            }
            $targetDate = Carbon::createFromFormat('Y-m-d', $dateOption, 'Asia/Jakarta');
        }

        $result = $syncService->sendDailyReportToAdminBidang($targetDate, (bool) $this->option('force'));

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
