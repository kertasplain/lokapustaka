<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJenisPerpustakaan extends Model
{
    protected $table = 'jenis_perpustakaans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'urutan',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
