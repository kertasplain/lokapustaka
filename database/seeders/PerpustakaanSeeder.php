<?php

namespace Database\Seeders;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Support\Uppercase;
use Illuminate\Database\Seeder;

class PerpustakaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mitra = User::query()->where('email', 'mitra@sitemo.test')->firstOrFail();
        $adminBidang = User::query()->where('email', 'bidang.perpustakaan@sitemo.test')->first();
        $superadmin = User::query()->where('email', 'superadmin@sitemo.test')->first();
        $magelang = Kabupaten::query()->where('kode', '3308')->firstOrFail();

        $samples = [
            [
                'npp' => '3308081000000001',
                'nama' => 'Perpustakaan Daerah Kabupaten Magelang (DISPUSPA)',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Letnan Tukiyat No. 2, Kota Mungkid',
                'kecamatan' => 'Mungkid',
                'desa' => 'Sawitan',
                'latitude' => -7.5892100,
                'longitude' => 110.2206500,
                'jumlah_pustakawan' => 8,
                'jumlah_tenaga_teknis' => 5,
                'jumlah_judul_buku' => 18500,
                'jumlah_eksemplar_buku' => 42000,
                'jumlah_koleksi_digital' => 3400,
                'luas_gedung' => 1250.00,
                'jumlah_pengunjung_bulanan' => 3200,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Jumat, 08:00 - 16:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Data lengkap dan dokumen SK telah terverifikasi.',
            ],
            [
                'npp' => '3308071000000002',
                'nama' => 'Perpustakaan SMAN 1 Muntilan',
                'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Ngadiretno No. 1, Muntilan',
                'kecamatan' => 'Muntilan',
                'desa' => 'Muntilan',
                'latitude' => -7.5824500,
                'longitude' => 110.2896200,
                'jumlah_pustakawan' => 3,
                'jumlah_tenaga_teknis' => 2,
                'jumlah_judul_buku' => 5400,
                'jumlah_eksemplar_buku' => 11800,
                'jumlah_koleksi_digital' => 450,
                'luas_gedung' => 310.00,
                'jumlah_pengunjung_bulanan' => 1600,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Jumat, 07:00 - 15:30',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            [
                'npp' => '3308021000000003',
                'nama' => 'Taman Baca Masyarakat Syailendra Borobudur',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Komunitas',
                'alamat' => 'Jl. Badrawati No. 19, Borobudur',
                'kecamatan' => 'Borobudur',
                'desa' => 'Borobudur',
                'latitude' => -7.6079000,
                'longitude' => 110.2038000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 2,
                'jumlah_judul_buku' => 980,
                'jumlah_eksemplar_buku' => 1650,
                'jumlah_koleksi_digital' => 120,
                'luas_gedung' => 75.00,
                'jumlah_pengunjung_bulanan' => 420,
                'status_akreditasi' => StatusAkreditasi::Belum,
                'jam_operasional' => 'Selasa - Minggu, 09:00 - 17:00',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            [
                'npp' => '3308111000000004',
                'nama' => 'Perpustakaan Universitas Muhammadiyah Magelang Kampus 2',
                'jenis_perpustakaan' => JenisPerpustakaan::PerguruanTinggi,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Mayjend Bambang Soegeng Km. 5, Mertoyudan',
                'kecamatan' => 'Mertoyudan',
                'desa' => 'Sumberrejo',
                'latitude' => -7.5162000,
                'longitude' => 110.2238000,
                'jumlah_pustakawan' => 7,
                'jumlah_tenaga_teknis' => 4,
                'jumlah_judul_buku' => 15200,
                'jumlah_eksemplar_buku' => 33500,
                'jumlah_koleksi_digital' => 5200,
                'luas_gedung' => 1120.00,
                'jumlah_pengunjung_bulanan' => 3800,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Sabtu, 07:30 - 20:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Akreditasi A dan dokumen NPP lengkap.',
            ],
            [
                'npp' => '3308171000000005',
                'nama' => 'Perpustakaan Desa Secang Mandiri',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Raya Secang - Temanggung No. 14',
                'kecamatan' => 'Secang',
                'desa' => 'Secang',
                'latitude' => -7.4281000,
                'longitude' => 110.2584000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 710,
                'jumlah_eksemplar_buku' => 1120,
                'jumlah_koleksi_digital' => 35,
                'luas_gedung' => 54.00,
                'jumlah_pengunjung_bulanan' => 230,
                'status_akreditasi' => StatusAkreditasi::C,
                'jam_operasional' => 'Senin - Jumat, 08:30 - 15:00',
                'status' => StatusVerifikasi::Revision,
                'catatan_verifikasi' => 'Mohon unggah ulang scan SK Kepala Desa yang terbaca jelas.',
            ],
            [
                'npp' => '3308201000000006',
                'nama' => 'Perpustakaan SMPN 1 Grabag',
                'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Raya Grabag No. 7',
                'kecamatan' => 'Grabag',
                'desa' => 'Grabag',
                'latitude' => -7.3728000,
                'longitude' => 110.3125000,
                'jumlah_pustakawan' => 2,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 3100,
                'jumlah_eksemplar_buku' => 6800,
                'jumlah_koleksi_digital' => 210,
                'luas_gedung' => 190.00,
                'jumlah_pengunjung_bulanan' => 940,
                'status_akreditasi' => StatusAkreditasi::B,
                'jam_operasional' => 'Senin - Jumat, 07:00 - 14:30',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Terverifikasi oleh Bidang Perpustakaan.',
            ],
            [
                'npp' => '3308011000000007',
                'nama' => 'Perpustakaan Khusus Balai Konservasi Menoreh',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Raya Salaman - Purworejo Km. 3',
                'kecamatan' => 'Salaman',
                'desa' => 'Salaman',
                'latitude' => -7.5905000,
                'longitude' => 110.1452000,
                'jumlah_pustakawan' => 2,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 1450,
                'jumlah_eksemplar_buku' => 2600,
                'jumlah_koleksi_digital' => 640,
                'luas_gedung' => 140.00,
                'jumlah_pengunjung_bulanan' => 360,
                'status_akreditasi' => StatusAkreditasi::B,
                'jam_operasional' => 'Senin - Jumat, 08:00 - 16:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Dokumen SK dan data koleksi sesuai.',
            ],
            [
                'npp' => '3308041000000008',
                'nama' => 'Perpustakaan Pondok Pesantren Al-Huda Salam',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Magelang - Yogyakarta Km. 21, Salam',
                'kecamatan' => 'Salam',
                'desa' => 'Salam',
                'latitude' => -7.6435000,
                'longitude' => 110.3092000,
                'jumlah_pustakawan' => 2,
                'jumlah_tenaga_teknis' => 2,
                'jumlah_judul_buku' => 2200,
                'jumlah_eksemplar_buku' => 4500,
                'jumlah_koleksi_digital' => 180,
                'luas_gedung' => 165.00,
                'jumlah_pengunjung_bulanan' => 780,
                'status_akreditasi' => StatusAkreditasi::C,
                'jam_operasional' => 'Setiap Hari, 08:00 - 20:00',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            [
                'npp' => '3308191000000009',
                'nama' => 'Rumah Baca Merbabu Pakis',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Komunitas',
                'alamat' => 'Jl. Kopeng - Pakis No. 11',
                'kecamatan' => 'Pakis',
                'desa' => 'Pakis',
                'latitude' => -7.4561000,
                'longitude' => 110.3712000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 520,
                'jumlah_eksemplar_buku' => 840,
                'jumlah_koleksi_digital' => 20,
                'luas_gedung' => 42.00,
                'jumlah_pengunjung_bulanan' => 170,
                'status_akreditasi' => StatusAkreditasi::Belum,
                'jam_operasional' => 'Rabu - Minggu, 10:00 - 16:00',
                'status' => StatusVerifikasi::Draft,
                'catatan_verifikasi' => null,
            ],
            [
                'npp' => '3308181000000010',
                'nama' => 'Perpustakaan Swasta Tegalrejo Lestari',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Pahlawan No. 28, Tegalrejo',
                'kecamatan' => 'Tegalrejo',
                'desa' => 'Tegalrejo',
                'latitude' => -7.4682000,
                'longitude' => 110.2735000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 880,
                'jumlah_eksemplar_buku' => 1450,
                'jumlah_koleksi_digital' => 75,
                'luas_gedung' => 70.00,
                'jumlah_pengunjung_bulanan' => 190,
                'status_akreditasi' => StatusAkreditasi::C,
                'jam_operasional' => 'Senin - Jumat, 09:00 - 16:00',
                'status' => StatusVerifikasi::Suspended,
                'catatan_verifikasi' => 'Ditangguhkan sementara untuk pemutakhiran izin operasional.',
            ],
        ];

        foreach ($samples as $sample) {
            $status = $sample['status'];
            $verifikator = $status === StatusVerifikasi::Suspended
                ? ($superadmin ?? $adminBidang)
                : ($adminBidang ?? $superadmin);

            $perpustakaan = Perpustakaan::updateOrCreate(
                ['npp' => Uppercase::text($sample['npp'])],
                [
                    'user_id' => $mitra->id,
                    'provinsi_id' => $magelang->provinsi_id,
                    'kabupaten_id' => $magelang->id,
                    'nama' => Uppercase::text($sample['nama']),
                    'jenis_perpustakaan' => $sample['jenis_perpustakaan'],
                    'status_kelembagaan' => Uppercase::text($sample['status_kelembagaan']),
                    'nama_pengelola' => Uppercase::text('Pengelola '.$sample['kecamatan']),
                    'kontak_pengelola' => '081234567890',
                    'email_pengelola' => Uppercase::lowercaseEmail($mitra->email),
                    'alamat' => Uppercase::text($sample['alamat']),
                    'kecamatan' => Uppercase::text($sample['kecamatan']),
                    'desa' => Uppercase::text($sample['desa']),
                    'latitude' => $sample['latitude'],
                    'longitude' => $sample['longitude'],
                    'jumlah_pustakawan' => $sample['jumlah_pustakawan'],
                    'jumlah_tenaga_teknis' => $sample['jumlah_tenaga_teknis'],
                    'jumlah_judul_buku' => $sample['jumlah_judul_buku'],
                    'jumlah_eksemplar_buku' => $sample['jumlah_eksemplar_buku'],
                    'jumlah_koleksi_digital' => $sample['jumlah_koleksi_digital'],
                    'jumlah_anggota' => max(50, (int) round($sample['jumlah_pengunjung_bulanan'] * 0.4)),
                    'luas_gedung' => $sample['luas_gedung'],
                    'jumlah_pengunjung_bulanan' => $sample['jumlah_pengunjung_bulanan'],
                    'status_akreditasi' => $sample['status_akreditasi'],
                    'badge_tpbis' => $isTpbis = in_array($sample['npp'], ['3308081000000001', '3308111000000004', '3308011000000007'], true),
                    'tahun_tpbis' => $isTpbis ? (int) now()->year : null,
                    'badge_akreditasi' => $isAkreditasi = $status === StatusVerifikasi::Verified && in_array($sample['status_akreditasi'], [StatusAkreditasi::A, StatusAkreditasi::B], true),
                    'tahun_akreditasi' => $isAkreditasi ? (int) now()->year : null,
                    'badge_catatan' => $status === StatusVerifikasi::Verified ? 'DITETAPKAN BERDASARKAN EVALUASI BIDANG PERPUSTAKAAN.' : null,
                    'badge_updated_at' => $status === StatusVerifikasi::Verified ? now()->subDays(1) : null,
                    'badge_updated_by' => $status === StatusVerifikasi::Verified ? $verifikator?->id : null,
                    'jam_operasional' => Uppercase::text($sample['jam_operasional']),
                    'status' => $status,
                    'catatan_verifikasi' => Uppercase::nullableText($sample['catatan_verifikasi']),
                    'verified_at' => $status === StatusVerifikasi::Verified ? now()->subDays(2) : null,
                    'verified_by' => $status === StatusVerifikasi::Verified ? $verifikator?->id : null,
                ],
            );

            if ($status === StatusVerifikasi::Verified) {
                $prevMonth = now()->subMonthNoOverflow();
                KunjunganBulanan::updateOrCreate(
                    [
                        'perpustakaan_id' => $perpustakaan->id,
                        'tahun' => (int) $prevMonth->year,
                        'bulan' => (int) $prevMonth->month,
                    ],
                    [
                        'user_id' => $mitra->id,
                        'jumlah_kunjungan' => max(50, $sample['jumlah_pengunjung_bulanan'] - 120),
                        'jumlah_anggota_baru' => 15,
                        'catatan' => 'REKAP BULAN SEBELUMNYA.',
                    ],
                );

                if (in_array($sample['npp'], ['3308081000000001', '3308111000000004'], true)) {
                    KunjunganBulanan::updateOrCreate(
                        [
                            'perpustakaan_id' => $perpustakaan->id,
                            'tahun' => (int) now()->year,
                            'bulan' => (int) now()->month,
                        ],
                        [
                            'user_id' => $mitra->id,
                            'jumlah_kunjungan' => $sample['jumlah_pengunjung_bulanan'],
                            'jumlah_anggota_baru' => 24,
                            'catatan' => 'REKAP BULAN BERJALAN.',
                        ],
                    );
                }
            }

            if ($status !== StatusVerifikasi::Draft && $perpustakaan->verifikasiLogs()->doesntExist()) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $perpustakaan->id,
                    'verifikator_id' => $mitra->id,
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => 'PENGAJUAN VERIFIKASI AWAL OLEH MITRA.',
                ]);

                if ($status !== StatusVerifikasi::Pending) {
                    VerifikasiLog::create([
                        'perpustakaan_id' => $perpustakaan->id,
                        'verifikator_id' => $verifikator?->id,
                        'status_sebelumnya' => StatusVerifikasi::Pending,
                        'status_sesudahnya' => $status,
                        'catatan' => Uppercase::nullableText($sample['catatan_verifikasi']),
                    ]);
                }
            }
        }
    }
}
