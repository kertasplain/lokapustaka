<?php

namespace App\Console\Commands;

use App\Models\CalendarEvent;
use App\Services\CalendarEventNotificationService;
use Illuminate\Console\Command;

class NotifyUpcomingCalendarEventsCommand extends Command
{
    public const DEFAULT_SCHEDULE_TIME = '07:30';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'events:notify-upcoming
        {--days=1 : Rentang hari ke depan untuk pengingat event}
        {--force : Kirim ulang walaupun sudah pernah dinotifikasi}
        {--scheduled : Mode scheduler otomatis (hanya berjalan pukul 07:30 WIB)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengirim notifikasi WhatsApp pengingat Calendar of Event mendatang ke Admin Bidang melalui GOWA';

    public function handle(CalendarEventNotificationService $notifier): int
    {
        $now = now(CalendarEvent::TIMEZONE);

        if ($this->option('scheduled') && $now->format('H:i') !== self::DEFAULT_SCHEDULE_TIME) {
            return self::SUCCESS;
        }

        $days = (int) $this->option('days');
        $force = (bool) $this->option('force');

        $result = $notifier->notifyUpcomingEvents($days, $force, $now);

        if ($result['skipped']) {
            $this->info($result['message']);

            return self::SUCCESS;
        }

        if ($result['failed'] > 0 && $result['sent'] === 0) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
