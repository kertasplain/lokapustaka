<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InlisliteInvalidWhatsappMember extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_RESOLVED = 'resolved';

    public const TYPE_NOT_ON_WHATSAPP = 'not_on_whatsapp';

    public const TYPE_INVALID_FORMAT = 'invalid_format';

    protected $fillable = [
        'member_no',
        'member_name',
        'phone',
        'failure_type',
        'reason',
        'failure_count',
        'last_due_date',
        'last_books_summary',
        'last_failed_at',
        'status',
        'admin_notified_at',
        'resolved_at',
        'resolved_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_due_date' => 'date',
            'failure_count' => 'integer',
            'last_failed_at' => 'datetime',
            'admin_notified_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function failureTypeLabel(): string
    {
        return match ($this->failure_type) {
            self::TYPE_INVALID_FORMAT => 'Nomor Kosong / Salah Format',
            default => 'Belum Terdaftar WhatsApp',
        };
    }
}
