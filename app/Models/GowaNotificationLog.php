<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GowaNotificationLog extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_SCHEDULED = 'scheduled';

    public const SOURCE_SYSTEM = 'system';

    public const TYPE_MITRA_ACTIVATION = 'mitra_activation';

    public const TYPE_CLAIM_NEW = 'claim_new';

    public const TYPE_DUE_REMINDER = 'due_reminder';

    public const TYPE_LOAN = 'loan';

    public const TYPE_RETURN = 'return';

    public const TYPE_DAILY_REPORT = 'daily_report';

    public const TYPE_CALENDAR_EVENT = 'calendar_event';

    public const TYPE_INVALID_WHATSAPP = 'invalid_whatsapp';

    public const TYPE_SECURITY_ALERT = 'security_alert';

    public const TYPE_TEST = 'test';

    public const TYPE_GENERAL = 'general';

    protected $fillable = [
        'notification_type',
        'recipient_name',
        'phone',
        'message',
        'status',
        'http_status',
        'error_message',
        'triggered_by',
        'trigger_source',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function typeLabel(): string
    {
        return match ($this->notification_type) {
            self::TYPE_MITRA_ACTIVATION => 'Link Aktivasi Mitra',
            self::TYPE_CLAIM_NEW => 'Klaim Perpustakaan',
            self::TYPE_DUE_REMINDER => 'Reminder H-1',
            self::TYPE_LOAN => 'Buku Terpinjam',
            self::TYPE_RETURN => 'Buku Kembali',
            self::TYPE_DAILY_REPORT => 'Laporan Harian',
            self::TYPE_CALENDAR_EVENT => 'Calendar of Event',
            self::TYPE_INVALID_WHATSAPP => 'Info WA Tidak Valid',
            self::TYPE_SECURITY_ALERT => 'Notif Keamanan',
            self::TYPE_TEST => 'Uji Coba',
            default => 'Umum',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'Terkirim',
            self::STATUS_FAILED => 'Gagal',
            default => ucfirst((string) $this->status),
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->trigger_source) {
            self::SOURCE_MANUAL => 'Manual',
            self::SOURCE_SCHEDULED => 'Jadwal Otomatis',
            default => 'Sistem',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function typeOptions(): array
    {
        return [
            ['value' => self::TYPE_MITRA_ACTIVATION, 'label' => 'Link Aktivasi Mitra'],
            ['value' => self::TYPE_CLAIM_NEW, 'label' => 'Klaim Perpustakaan'],
            ['value' => self::TYPE_DUE_REMINDER, 'label' => 'Reminder H-1'],
            ['value' => self::TYPE_LOAN, 'label' => 'Buku Terpinjam'],
            ['value' => self::TYPE_RETURN, 'label' => 'Buku Kembali'],
            ['value' => self::TYPE_DAILY_REPORT, 'label' => 'Laporan Harian'],
            ['value' => self::TYPE_CALENDAR_EVENT, 'label' => 'Calendar of Event'],
            ['value' => self::TYPE_INVALID_WHATSAPP, 'label' => 'Info WA Tidak Valid'],
            ['value' => self::TYPE_SECURITY_ALERT, 'label' => 'Notif Keamanan'],
            ['value' => self::TYPE_TEST, 'label' => 'Uji Coba'],
            ['value' => self::TYPE_GENERAL, 'label' => 'Umum'],
        ];
    }
}
