<?php

namespace App\Models;

use Database\Factories\ProvinsiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provinsi extends Model
{
    /** @use HasFactory<ProvinsiFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
    ];

    public function kabupatens(): HasMany
    {
        return $this->hasMany(Kabupaten::class);
    }

    public function perpustakaans(): HasMany
    {
        return $this->hasMany(Perpustakaan::class);
    }
}
