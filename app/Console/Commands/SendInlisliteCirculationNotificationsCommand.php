<?php

namespace App\Console\Commands;

use App\Models\InlisliteReminderLog;
use App\Services\IndonesianHolidayService;
use App\Services\InlisliteReminderService;
use App\Services\InlisliteSettingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendInlisliteCirculationNotificationsCommand extends Command
{
    protected $signature = 'inlislite:send-circulation-notifications
        {--type=all : Jenis notifikasi (all|loan|return)}
        {--date= : Tanggal transaksi YYYY-MM-DD}
        {--force : Kirim ulang meski item sudah pernah dikirim}
        {--scheduled : Mode terjadwal otomatis saat ada buku terpinjam atau buku kembali}';

    protected $description = 'Mengirim notifikasi WhatsApp otomatis buku terpinjam dan buku kembali dari INLISLite v3.3 dengan jeda 20 detik per anggota.';

    public function handle(
        InlisliteSettingService $settings,
        InlisliteReminderService $service,
        IndonesianHolidayService $holidays,
    ): int {
        $config = $settings->config();
        $isScheduled = (bool) $this->option('scheduled');
        $force = (bool) $this->option('force');

        if ($isScheduled) {
            if (! $config['is_configured']) {
                return self::SUCCESS;
            }

            if (! $config['loan_notif_enabled'] && ! $config['return_notif_enabled']) {
                return self::SUCCESS;
            }

            $now = now('Asia/Jakarta');
            if (! $force && $holidays->shouldSkipScheduledNotifications($now)) {
                $holidayName = $holidays->getHolidayName($now) ?? 'Hari Libur Nasional';
                $this->info("Hari libur nasional ({$now->format('Y-m-d')} — {$holidayName}): pengiriman otomatis notifikasi buku terpinjam/kembali dilewati.");

                return self::SUCCESS;
            }
        }

        $typeOption = strtolower(trim((string) ($this->option('type') ?? 'all')));
        if (! in_array($typeOption, ['all', InlisliteReminderLog::TYPE_LOAN, InlisliteReminderLog::TYPE_RETURN], true)) {
            $this->error('Opsi --type harus salah satu dari: all, loan, return.');

            return self::FAILURE;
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

        $types = match ($typeOption) {
            InlisliteReminderLog::TYPE_LOAN => [InlisliteReminderLog::TYPE_LOAN],
            InlisliteReminderLog::TYPE_RETURN => [InlisliteReminderLog::TYPE_RETURN],
            default => array_values(array_filter([
                (! $isScheduled || $config['loan_notif_enabled']) ? InlisliteReminderLog::TYPE_LOAN : null,
                (! $isScheduled || $config['return_notif_enabled']) ? InlisliteReminderLog::TYPE_RETURN : null,
            ])),
        };

        $hasFailure = false;
        $hasDispatchedAny = false;

        foreach ($types as $type) {
            $result = $service->sendCirculationNotifications($type, null, $targetDate, $force, $hasDispatchedAny);

            if (($result['sent'] ?? 0) > 0 || ($result['failed'] ?? 0) > 0) {
                $hasDispatchedAny = true;
            }

            if (! $result['ok']) {
                $this->error($result['message']);
                $hasFailure = true;
            } else {
                $this->info($result['message']);
            }
        }

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
