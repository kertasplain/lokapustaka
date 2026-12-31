<?php

namespace App\Console\Commands;

use App\Services\IndonesianHolidayService;
use App\Services\InlisliteReminderService;
use App\Services\InlisliteSettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendInlisliteDueRemindersCommand extends Command
{
    protected $signature = 'inlislite:send-reminders
        {--date= : Tanggal jatuh tempo YYYY-MM-DD}
        {--force : Kirim ulang meski sudah pernah terkirim}
        {--scheduled : Mode terjadwal (hanya jalan jika aktif dan sesuai jam kirim WIB)}';

    protected $description = 'Membaca peminjaman buku INLISLite v3.3 via SSH dan mengirim reminder WhatsApp H-1 melalui GOWA.';

    public function handle(
        InlisliteSettingService $settings,
        InlisliteReminderService $service,
        IndonesianHolidayService $holidays,
    ): int {
        $config = $settings->config();
        $now = now('Asia/Jakarta');

        if ($this->option('scheduled')) {
            if (! $config['enabled']) {
                return self::SUCCESS;
            }

            if (! $this->option('force') && $holidays->shouldSkipScheduledNotifications($now)) {
                $holidayName = $holidays->getHolidayName($now) ?? 'Hari Libur Nasional';
                $this->info("Hari libur nasional ({$now->format('Y-m-d')} — {$holidayName}): pengiriman otomatis pengingat H-1 dilewati.");

                return self::SUCCESS;
            }

            if ($now->format('H:i') !== $config['send_time']) {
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

        $result = $service->sendDueReminders(null, $targetDate, (bool) $this->option('force'));

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
