<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MitraActivationLog extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const TRIGGER_REGISTER = 'register';

    public const TRIGGER_RESEND = 'resend';

    public const TRIGGER_ADMIN = 'admin';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'phone',
        'trigger_type',
        'status',
        'http_status',
        'error_message',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'Terkirim',
            self::STATUS_FAILED => 'Gagal',
            self::STATUS_SKIPPED => 'Dilewati',
            default => ucfirst((string) $this->status),
        };
    }

    public function triggerLabel(): string
    {
        return match ($this->trigger_type) {
            self::TRIGGER_REGISTER => 'Pendaftaran',
            self::TRIGGER_RESEND => 'Kirim Ulang Mitra',
            self::TRIGGER_ADMIN => 'Kirim Ulang Admin',
            default => ucfirst((string) $this->trigger_type),
        };
    }
}
