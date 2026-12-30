<?php

namespace Database\Seeders;

use App\Enums\JenisPerpustakaan;
use App\Models\MasterJenisPerpustakaan;
use App\Support\Uppercase;
use Illuminate\Database\Seeder;

class MasterJenisPerpustakaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            [
                'kode' => JenisPerpustakaan::Umum->value,
                'nama' => JenisPerpustakaan::Umum->label(),
                'deskripsi' => 'Perpustakaan yang melayani masyarakat umum (Kabupaten, Kecamatan, Desa/Kelurahan, TBM).',
                'urutan' => 1,
            ],
            [
                'kode' => JenisPerpustakaan::Sekolah->value,
                'nama' => JenisPerpustakaan::Sekolah->label(),
                'deskripsi' => 'Perpustakaan pada satuan pendidikan dasar dan menengah (SD/MI, SMP/MTs, SMA/SMK/MA).',
                'urutan' => 2,
            ],
            [
                'kode' => JenisPerpustakaan::Khusus->value,
                'nama' => JenisPerpustakaan::Khusus->label(),
                'deskripsi' => 'Perpustakaan milik lembaga pemerintah, swasta, pondok pesantren, atau komunitas khusus.',
                'urutan' => 3,
            ],
            [
                'kode' => JenisPerpustakaan::PerguruanTinggi->value,
                'nama' => JenisPerpustakaan::PerguruanTinggi->label(),
                'deskripsi' => 'Perpustakaan pada universitas, institut, sekolah tinggi, akademi, atau politeknik.',
                'urutan' => 4,
            ],
        ];

        foreach ($defaults as $item) {
            MasterJenisPerpustakaan::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => Uppercase::text($item['nama']),
                    'deskripsi' => Uppercase::text($item['deskripsi']),
                    'urutan' => $item['urutan'],
                    'is_active' => true,
                ],
            );
        }
    }
}
