<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerpusnasSyncLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sumber',
        'referensi',
        'status',
        'total_diproses',
        'total_dibuat',
        'total_diperbarui',
        'total_dilewati',
        'ringkasan',
        'detail_errors',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_diproses' => 'integer',
            'total_dibuat' => 'integer',
            'total_diperbarui' => 'integer',
            'total_dilewati' => 'integer',
            'detail_errors' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
