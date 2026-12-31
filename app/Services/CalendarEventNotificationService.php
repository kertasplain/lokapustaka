<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\GowaNotificationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

class CalendarEventNotificationService
{
    public function __construct(
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowa,
    ) {}

    /**
     * @return array{skipped: bool, sent: int, failed: int, message: string}
     */
    public function notifyNewEventIfUpcoming(CalendarEvent $event, ?Carbon $now = null): array
    {
        if (! $event->is_published) {
            return [
                'skipped' => true,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Event masih berstatus draft sehingga notifikasi WhatsApp tidak dikirim.',
            ];
        }

        if (! $event->isUpcoming($now)) {
            return [
                'skipped' => true,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Tanggal event sudah berlalu sehingga notifikasi WhatsApp tidak dikirim.',
            ];
        }

        $recipients = $this->resolveRecipients();
        if ($recipients === null) {
            return [
                'skipped' => true,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Notifikasi WhatsApp GOWA belum aktif atau nomor Admin Bidang belum dikonfigurasi.',
            ];
        }

        $message = $this->formatSingleEventMessage($event, 'Event Baru Dijadwalkan', $now);
        $dispatch = $this->broadcast(
            $recipients,
            $message,
            'Admin Bidang ('.Str::limit($event->judul, 80).')',
            auth()->id() ?? $event->created_by,
            auth()->check() ? GowaNotificationLog::SOURCE_MANUAL : GowaNotificationLog::SOURCE_SYSTEM,
        );

        if ($dispatch['sent'] > 0) {
            $event->forceFill(['notified_created_at' => now()])->save();
        }

        return [
            'skipped' => false,
            'sent' => $dispatch['sent'],
            'failed' => $dispatch['failed'],
            'message' => $this->buildDispatchSummary('Notifikasi event baru', $dispatch['sent'], $dispatch['failed']),
        ];
    }

    /**
     * @return array{ok: bool, sent: int, failed: int, message: string}
     */
    public function notifySingleEvent(CalendarEvent $event, ?Carbon $now = null): array
    {
        $recipients = $this->resolveRecipients();
        if ($recipients === null) {
            return [
                'ok' => false,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Notifikasi WhatsApp GOWA belum aktif atau nomor penerima Admin Bidang belum diatur.',
            ];
        }

        $message = $this->formatSingleEventMessage($event, 'Pengingat Calendar of Event', $now);
        $dispatch = $this->broadcast(
            $recipients,
            $message,
            'Admin Bidang ('.Str::limit($event->judul, 80).')',
            auth()->id() ?? $event->created_by,
            auth()->check() ? GowaNotificationLog::SOURCE_MANUAL : GowaNotificationLog::SOURCE_SYSTEM,
        );

        if ($dispatch['sent'] > 0) {
            $updates = ['notified_upcoming_at' => now()];
            if ($event->notified_created_at === null) {
                $updates['notified_created_at'] = now();
            }
            $event->forceFill($updates)->save();
        }

        return [
            'ok' => $dispatch['sent'] > 0,
            'sent' => $dispatch['sent'],
            'failed' => $dispatch['failed'],
            'message' => $this->buildDispatchSummary('Notifikasi event ke Admin Bidang', $dispatch['sent'], $dispatch['failed']),
        ];
    }

    /**
     * @return array{skipped: bool, events_count: int, sent: int, failed: int, message: string}
     */
    public function notifyUpcomingEvents(int $daysBefore = 1, bool $force = false, ?Carbon $now = null): array
    {
        $daysBefore = max(0, min(30, $daysBefore));
        $current = ($now ?? now(CalendarEvent::TIMEZONE))->copy()->setTimezone(CalendarEvent::TIMEZONE);
        $today = $current->copy()->startOfDay();
        $endDate = $today->copy()->addDays($daysBefore);

        $query = CalendarEvent::query()
            ->published()
            ->whereDate('tanggal_mulai', '>=', $today->toDateString())
            ->whereDate('tanggal_mulai', '<=', $endDate->toDateString())
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai');

        if (! $force) {
            $query->whereNull('notified_upcoming_at');
        }

        $events = $query->get();

        if ($events->isEmpty()) {
            return [
                'skipped' => true,
                'events_count' => 0,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Tidak ada event mendatang yang perlu dikirimkan notifikasi saat ini.',
            ];
        }

        $recipients = $this->resolveRecipients();
        if ($recipients === null) {
            return [
                'skipped' => true,
                'events_count' => $events->count(),
                'sent' => 0,
                'failed' => 0,
                'message' => 'Notifikasi WhatsApp GOWA belum aktif atau nomor penerima Admin Bidang belum diatur.',
            ];
        }

        $message = $this->formatUpcomingDigestMessage($events, $today);
        $dispatch = $this->broadcast(
            $recipients,
            $message,
            'Admin Bidang (Pengingat Event)',
            null,
            GowaNotificationLog::SOURCE_SCHEDULED,
        );

        if (($dispatch['sent'] + $dispatch['failed']) > 0) {
            CalendarEvent::query()
                ->whereIn('id', $events->pluck('id')->all())
                ->update(['notified_upcoming_at' => now()]);
        }

        return [
            'skipped' => false,
            'events_count' => $events->count(),
            'sent' => $dispatch['sent'],
            'failed' => $dispatch['failed'],
            'message' => $this->buildDispatchSummary(
                "Pengingat {$events->count()} event mendatang",
                $dispatch['sent'],
                $dispatch['failed'],
            ),
        ];
    }

    public function isReady(): bool
    {
        return $this->resolveRecipients() !== null;
    }

    public function recipientsCount(): int
    {
        $config = $this->gowaSettings->config();

        return count($this->gowa->parseRecipients($config['admin_bidang_phones']));
    }

    /**
     * @return list<string>|null
     */
    private function resolveRecipients(): ?array
    {
        $config = $this->gowaSettings->config();

        if (! $config['enabled'] || $config['base_url'] === '') {
            return null;
        }

        $recipients = $this->gowa->parseRecipients($config['admin_bidang_phones']);

        return $recipients === [] ? null : $recipients;
    }

    /**
     * @param  list<string>  $recipients
     * @return array{sent: int, failed: int}
     */
    private function broadcast(
        array $recipients,
        string $message,
        string $recipientName = 'Admin Bidang',
        ?int $triggeredBy = null,
        string $source = GowaNotificationLog::SOURCE_SYSTEM,
    ): array {
        $sent = 0;
        $failed = 0;
        $lastRecipient = null;

        foreach ($recipients as $recipient) {
            if ($lastRecipient !== null && $lastRecipient !== $recipient) {
                Sleep::for(GowaNotificationService::INTER_RECIPIENT_DELAY_SECONDS)->seconds();
            }

            $result = $this->gowa->sendMessage($recipient, $message, [
                'notification_type' => GowaNotificationLog::TYPE_CALENDAR_EVENT,
                'recipient_name' => $recipientName,
                'triggered_by' => $triggeredBy,
                'trigger_source' => $source,
            ]);
            $lastRecipient = $recipient;

            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    private function formatSingleEventMessage(CalendarEvent $event, string $heading, ?Carbon $now = null): string
    {
        $event->loadMissing('creator:id,name');
        $today = ($now ?? now(CalendarEvent::TIMEZONE))->copy()->setTimezone(CalendarEvent::TIMEZONE)->startOfDay();
        $daysLabel = $this->relativeDayLabel($event->startDateWib(), $today);

        $lines = [
            "*[SITEMO] {$heading}*",
            '',
            "Kegiatan: *{$event->judul}*",
            "Kategori: {$event->kategori}",
            "Jadwal: {$event->formatTanggalLabel()} ({$daysLabel})",
            "Waktu: {$event->formatWaktuLabel()}",
            "Lokasi: {$event->lokasi}",
        ];

        if (filled($event->penyelenggara)) {
            $lines[] = "Penyelenggara: {$event->penyelenggara}";
        }

        if ($event->creator?->name) {
            $lines[] = "Diinput oleh: {$event->creator->name}";
        }

        if (filled($event->deskripsi)) {
            $lines[] = '';
            $lines[] = 'Deskripsi: '.Str::limit((string) $event->deskripsi, 280);
        }

        $lines[] = '';
        $lines[] = 'Lihat Calendar of Event:';
        $lines[] = route('kalender-event.index');

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, CalendarEvent>  $events
     */
    private function formatUpcomingDigestMessage(Collection $events, Carbon $today): string
    {
        $lines = [
            '*[SITEMO] Pengingat Calendar of Event Mendatang*',
            "Total kegiatan akan datang: *{$events->count()} event*",
            '',
        ];

        foreach ($events->values() as $index => $event) {
            $number = $index + 1;
            $daysLabel = $this->relativeDayLabel($event->startDateWib(), $today);
            $lines[] = "{$number}. *{$event->judul}* ({$event->kategori})";
            $lines[] = "   Tanggal: {$event->formatTanggalLabel()} — *{$daysLabel}*";
            $lines[] = "   Waktu: {$event->formatWaktuLabel()}";
            $lines[] = "   Lokasi: {$event->lokasi}";
            if (filled($event->penyelenggara)) {
                $lines[] = "   Penyelenggara: {$event->penyelenggara}";
            }
            $lines[] = '';
        }

        $lines[] = 'Lihat selengkapnya di Calendar of Event:';
        $lines[] = route('kalender-event.index');

        return implode("\n", $lines);
    }

    private function relativeDayLabel(Carbon $eventDate, Carbon $today): string
    {
        $diff = (int) $today->diffInDays($eventDate, false);

        if ($diff === 0) {
            return 'Hari Ini';
        }

        if ($diff === 1) {
            return 'Besok';
        }

        if ($diff > 1) {
            return "H-{$diff}";
        }

        return 'Sedang Berlangsung / Lewat';
    }

    private function buildDispatchSummary(string $prefix, int $sent, int $failed): string
    {
        if ($failed === 0) {
            return "{$prefix} berhasil dikirim ke {$sent} nomor Admin Bidang.";
        }

        if ($sent > 0) {
            return "{$prefix} terkirim ke {$sent} nomor Admin Bidang, gagal {$failed} nomor.";
        }

        return "{$prefix} gagal dikirim ({$failed} nomor gagal).";
    }
}
