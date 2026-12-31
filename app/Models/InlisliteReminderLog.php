<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InlisliteReminderLog extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const TYPE_DUE_REMINDER = 'due_reminder';

    public const TYPE_LOAN = 'loan';

    public const TYPE_RETURN = 'return';

    protected $fillable = [
        'notification_type',
        'due_date',
        'member_no',
        'member_name',
        'phone',
        'books_count',
        'books_summary',
        'loan_item_ids',
        'status',
        'error_message',
        'sent_at',
        'triggered_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'books_count' => 'integer',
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
            self::TYPE_LOAN => 'Buku Terpinjam',
            self::TYPE_RETURN => 'Buku Kembali',
            default => 'Reminder H-1',
        };
    }
}
