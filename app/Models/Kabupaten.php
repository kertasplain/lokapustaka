<?php

namespace App\Models;

use Database\Factories\KabupatenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kabupaten extends Model
{
    /** @use HasFactory<KabupatenFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'provinsi_id',
        'kode',
        'nama',
        'tipe',
    ];

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function perpustakaans(): HasMany
    {
        return $this->hasMany(Perpustakaan::class);
    }

    public function kecamatans(): HasMany
    {
        return $this->hasMany(Kecamatan::class);
    }
}
