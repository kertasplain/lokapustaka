<?php

namespace App\Console\Commands;

use App\Services\GowaSettingService;
use App\Services\IndonesianHolidayService;
use App\Services\InvalidWhatsappMemberService;
use Illuminate\Console\Command;

class NotifyInvalidWhatsappMembersCommand extends Command
{
    protected $signature = 'inlislite:notify-invalid-whatsapp
        {--scheduled : Mode terjadwal (jalan otomatis pukul 08:00 WIB untuk pemustaka baru yang belum diingatkan)}
        {--force : Kirim ulang untuk semua pemustaka berstatus perlu diperbarui}';

    protected $description = 'Mengirim pengingat ke Admin Bidang via GOWA untuk memberi tahu pemustaka agar memperbarui nomor HP yang tidak terdaftar di WhatsApp.';

    public function handle(
        GowaSettingService $gowaSettings,
        InvalidWhatsappMemberService $service,
        IndonesianHolidayService $holidays,
    ): int {
        if ($this->option('scheduled')) {
            $gowa = $gowaSettings->config();
            if (! $gowa['enabled'] || $gowa['base_url'] === '') {
                return self::SUCCESS;
            }

            $now = now('Asia/Jakarta');
            if (! $this->option('force') && $holidays->shouldSkipScheduledNotifications($now)) {
                $holidayName = $holidays->getHolidayName($now) ?? 'Hari Libur Nasional';
                $this->info("Hari libur nasional ({$now->format('Y-m-d')} — {$holidayName}): pengiriman otomatis pengingat pembaruan nomor WA pemustaka dilewati.");

                return self::SUCCESS;
            }

            if ($now->format('H:i') !== InvalidWhatsappMemberService::SCHEDULED_NOTIFY_TIME) {
                return self::SUCCESS;
            }
        }

        $onlyUnnotified = ! (bool) $this->option('force');
        $result = $service->notifyAdminBidang($onlyUnnotified);

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
