<?php

namespace App\Services;

use App\Models\GowaNotificationLog;
use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Throwable;

class InvalidWhatsappMemberService
{
    public const SCHEDULED_NOTIFY_TIME = '08:00';

    public const TEMPLATE_SETTING_KEY = 'invalid_whatsapp_message_template';

    public const TEMPLATE_CACHE_KEY = 'invalid_whatsapp:message_template';

    public const DEFAULT_MESSAGE_TEMPLATE = <<<'TEXT'
📱 *Pengingat Pembaruan Nomor WhatsApp — {nama_instansi}*

{salam_waktu}, Admin Bidang! 👋
📅 {tanggal}

Terdapat *{jumlah_pemustaka} pemustaka* yang nomor HP-nya belum terdaftar di WhatsApp atau belum lengkap di data anggota INLISLite:

{daftar_pemustaka}

Mohon bantu menginformasikan pemustaka di atas agar memperbarui nomor WhatsApp aktif di data anggota INLISLite supaya notifikasi peminjaman buku dapat tersampaikan dengan baik. ✨

🔗 Lihat daftar lengkap & tandai sudah diperbarui:
{link_daftar}

Terima kasih atas kerja samanya! 🙏
*Bidang Perpustakaan — {nama_instansi}*
📍 {alamat_perpustakaan}
TEXT;

    public function __construct(
        private readonly GowaNotificationService $gowaNotifier,
        private readonly GowaSettingService $gowaSettings,
        private readonly SiteSettingCacheService $siteSettings,
    ) {}

    /**
     * @return array{type: string, reason: string}|null
     */
    public function classifyFailure(?string $errorMessage, ?int $httpStatus = null): ?array
    {
        $error = trim((string) $errorMessage);

        if (
            $httpStatus === 400
            || stripos($error, 'Nomor tidak ada di Whatsapp') !== false
            || stripos($error, 'status HTTP 400') !== false
            || stripos($error, 'not on WhatsApp') !== false
        ) {
            return [
                'type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
                'reason' => 'Nomor tidak ada di Whatsapp',
            ];
        }

        if (
            stripos($error, 'kosong atau tidak valid') !== false
            || stripos($error, 'Format nomor WhatsApp') !== false
        ) {
            return [
                'type' => InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT,
                'reason' => 'Nomor WhatsApp anggota kosong atau tidak valid.',
            ];
        }

        return null;
    }

    public function recordFailure(
        string $memberNo,
        string $memberName,
        ?string $phone,
        ?string $errorMessage,
        ?int $httpStatus = null,
        ?string $dueDate = null,
        ?string $booksSummary = null,
    ): ?InlisliteInvalidWhatsappMember {
        $classified = $this->classifyFailure($errorMessage, $httpStatus);
        if ($classified === null) {
            return null;
        }

        $memberNo = trim($memberNo) !== '' ? trim($memberNo) : 'TANPA-NO';
        $memberName = trim($memberName) !== '' ? trim($memberName) : 'Anggota';
        $cleanPhone = $phone !== null && trim($phone) !== '' ? trim($phone) : null;

        $existing = InlisliteInvalidWhatsappMember::query()
            ->where('member_no', $memberNo)
            ->first();

        if ($existing) {
            $existing->forceFill([
                'member_name' => $memberName,
                'phone' => $cleanPhone,
                'failure_type' => $classified['type'],
                'reason' => $classified['reason'],
                'failure_count' => $existing->failure_count + 1,
                'last_due_date' => $dueDate,
                'last_books_summary' => $booksSummary,
                'last_failed_at' => now(),
                'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
                'admin_notified_at' => null,
                'resolved_at' => null,
                'resolved_by' => null,
            ])->save();

            return $existing;
        }

        return InlisliteInvalidWhatsappMember::create([
            'member_no' => $memberNo,
            'member_name' => $memberName,
            'phone' => $cleanPhone,
            'failure_type' => $classified['type'],
            'reason' => $classified['reason'],
            'failure_count' => 1,
            'last_due_date' => $dueDate,
            'last_books_summary' => $booksSummary,
            'last_failed_at' => now(),
            'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
            'admin_notified_at' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ]);
    }

    public function autoResolveOnSuccess(string $memberNo): void
    {
        $record = InlisliteInvalidWhatsappMember::query()
            ->pending()
            ->where('member_no', trim($memberNo))
            ->first();

        if (! $record) {
            return;
        }

        $record->forceFill([
            'status' => InlisliteInvalidWhatsappMember::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by' => null,
            'notes' => 'Otomatis terselesaikan: pengiriman reminder WhatsApp berhasil.',
        ])->save();
    }

    public function getMessageTemplate(): string
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return self::DEFAULT_MESSAGE_TEMPLATE;
            }

            /** @var string $cached */
            $cached = Cache::remember(
                self::TEMPLATE_CACHE_KEY,
                now()->addHours(12),
                function (): string {
                    $stored = SiteSetting::query()
                        ->where('key', self::TEMPLATE_SETTING_KEY)
                        ->value('value');

                    return is_string($stored) && trim($stored) !== ''
                        ? $stored
                        : self::DEFAULT_MESSAGE_TEMPLATE;
                },
            );

            return $cached;
        } catch (Throwable) {
            return self::DEFAULT_MESSAGE_TEMPLATE;
        }
    }

    public function updateMessageTemplate(?string $template): void
    {
        $clean = trim((string) $template);
        $value = $clean !== '' ? $clean : self::DEFAULT_MESSAGE_TEMPLATE;

        SiteSetting::updateOrCreate(
            ['key' => self::TEMPLATE_SETTING_KEY],
            ['value' => $value],
        );

        Cache::forget(self::TEMPLATE_CACHE_KEY);
    }

    /**
     * @param  Collection<int, InlisliteInvalidWhatsappMember>  $members
     */
    public function formatAdminReminderMessage(Collection $members): string
    {
        $site = $this->siteSettings->all();
        $instansi = (string) ($site['instansi_nama'] ?? 'DISPUSPA KABUPATEN MAGELANG');
        $total = $members->count();
        $shown = $members->take(25)->values();

        $listLines = [];
        foreach ($shown as $index => $member) {
            $num = $index + 1;
            $phoneLabel = $member->phone ?: '(kosong)';
            $listLines[] = "{$num}. *{$member->member_name}* (No: {$member->member_no})";
            $listLines[] = "   HP: {$phoneLabel} — {$member->reason} ({$member->failure_count}x gagal)";
        }

        if ($total > 25) {
            $remaining = $total - 25;
            $listLines[] = '';
            $listLines[] = "_...dan {$remaining} pemustaka lainnya._";
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $hour = (int) $nowWib->format('G');
        $salamWaktu = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $tanggal = $nowWib->copy()->locale('id')->translatedFormat('l, j F Y');

        $template = $this->getMessageTemplate();

        return strtr($template, [
            '{nama_instansi}' => $instansi,
            '{salam_waktu}' => $salamWaktu,
            '{tanggal}' => $tanggal,
            '{jumlah_pemustaka}' => number_format($total, 0, ',', '.'),
            '{daftar_pemustaka}' => implode("\n", $listLines),
            '{link_daftar}' => route('invalid-whatsapp.index'),
            '{jam_jadwal}' => self::SCHEDULED_NOTIFY_TIME,
            '{alamat_perpustakaan}' => (string) ($site['kontak_alamat'] ?? '-'),
            '{telepon_perpustakaan}' => (string) ($site['kontak_telepon'] ?? '-'),
            '{email_perpustakaan}' => (string) ($site['kontak_email'] ?? '-'),
        ]);
    }

    /**
     * @return array{ok: bool, skipped: bool, members_count: int, sent: int, failed: int, message: string}
     */
    public function notifyAdminBidang(
        bool $onlyUnnotified = false,
        ?InlisliteInvalidWhatsappMember $singleMember = null,
        ?User $triggeredBy = null,
    ): array {
        if ($singleMember !== null) {
            $members = collect([$singleMember]);
        } else {
            $query = InlisliteInvalidWhatsappMember::query()
                ->pending()
                ->orderByDesc('last_failed_at')
                ->orderBy('member_name');

            if ($onlyUnnotified) {
                $query->whereNull('admin_notified_at');
            }

            $members = $query->get();
        }

        if ($members->isEmpty()) {
            return [
                'ok' => true,
                'skipped' => true,
                'members_count' => 0,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Tidak ada pembaruan nomor WA pemustaka yang perlu dikirimkan pengingat.',
            ];
        }

        $gowaConfig = $this->gowaSettings->config();
        if ($gowaConfig['base_url'] === '') {
            return [
                'ok' => false,
                'skipped' => false,
                'members_count' => $members->count(),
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
                'members_count' => $members->count(),
                'sent' => 0,
                'failed' => 0,
                'message' => 'Nomor WhatsApp / ID grup Admin Bidang belum diisi di menu Notifikasi WhatsApp (GOWA).',
            ];
        }

        $message = $this->formatAdminReminderMessage($members);
        $sent = 0;
        $failed = 0;
        $lastRecipient = null;

        foreach ($recipients as $recipient) {
            if ($lastRecipient !== null && $lastRecipient !== $recipient) {
                Sleep::for(GowaNotificationService::INTER_RECIPIENT_DELAY_SECONDS)->seconds();
            }

            $result = $this->gowaNotifier->sendMessage($recipient, $message, [
                'notification_type' => GowaNotificationLog::TYPE_INVALID_WHATSAPP,
                'recipient_name' => 'Admin Bidang ('.$members->count().' pemustaka)',
                'triggered_by' => $triggeredBy?->id,
                'trigger_source' => $triggeredBy
                    ? GowaNotificationLog::SOURCE_MANUAL
                    : GowaNotificationLog::SOURCE_SCHEDULED,
            ]);
            $lastRecipient = $recipient;

            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        if (($sent + $failed) > 0) {
            InlisliteInvalidWhatsappMember::query()
                ->whereIn('id', $members->pluck('id')->all())
                ->update(['admin_notified_at' => now()]);
        }

        $count = $members->count();

        return [
            'ok' => $sent > 0,
            'skipped' => false,
            'members_count' => $count,
            'sent' => $sent,
            'failed' => $failed,
            'message' => $sent > 0
                ? "Pengingat pembaruan nomor WA pemustaka ({$count} anggota) berhasil dikirim ke {$sent} nomor Admin Bidang".($failed > 0 ? ", gagal {$failed} nomor." : '.')
                : "Gagal mengirim pengingat ke Admin Bidang ({$failed} nomor gagal).",
        ];
    }

    /**
     * @return array{pending: int, not_on_whatsapp: int, invalid_format: int, resolved: int, unnotified: int, total: int}
     */
    public function getStats(): array
    {
        return [
            'pending' => InlisliteInvalidWhatsappMember::pending()->count(),
            'not_on_whatsapp' => InlisliteInvalidWhatsappMember::pending()
                ->where('failure_type', InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP)
                ->count(),
            'invalid_format' => InlisliteInvalidWhatsappMember::pending()
                ->where('failure_type', InlisliteInvalidWhatsappMember::TYPE_INVALID_FORMAT)
                ->count(),
            'resolved' => InlisliteInvalidWhatsappMember::resolved()->count(),
            'unnotified' => InlisliteInvalidWhatsappMember::pending()
                ->whereNull('admin_notified_at')
                ->count(),
            'total' => InlisliteInvalidWhatsappMember::query()->count(),
        ];
    }
}
