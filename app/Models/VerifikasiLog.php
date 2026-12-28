<?php

namespace App\Models;

use App\Enums\StatusVerifikasi;
use Database\Factories\VerifikasiLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiLog extends Model
{
    /** @use HasFactory<VerifikasiLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'perpustakaan_id',
        'verifikator_id',
        'status_sebelumnya',
        'status_sesudahnya',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_sebelumnya' => StatusVerifikasi::class,
            'status_sesudahnya' => StatusVerifikasi::class,
        ];
    }

    public function perpustakaan(): BelongsTo
    {
        return $this->belongsTo(Perpustakaan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikator_id');
    }
}
