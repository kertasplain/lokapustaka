<?php

namespace Database\Seeders;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use Illuminate\Database\Seeder;

class PerpustakaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $mitra = User::query()->where('email', 'mitra@sitemo.test')->firstOrFail();
        $adminBandung = User::query()->where('email', 'admin.kabupaten@sitemo.test')->first();
        $superadmin = User::query()->where('email', 'superadmin@sitemo.test')->first();

        $kabupatenMap = Kabupaten::query()
            ->whereIn('kode', ['3273', '3171', '3374', '3471', '3578', '5171', '7371', '1271'])
            ->get(['id', 'provinsi_id', 'kode'])
            ->keyBy('kode');

        $samples = [
            // Kota Bandung (3273) - 1 draft, 2 pending, 1 revision, 1 verified
            [
                'kab_kode' => '3273',
                'npp' => '3273011000000001',
                'nama' => 'Perpustakaan Komunitas Braga Membaca',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Komunitas',
                'alamat' => 'Jl. Braga No. 45, Sumur Bandung',
                'kecamatan' => 'Sumur Bandung',
                'desa' => 'Braga',
                'latitude' => -6.9174639,
                'longitude' => 107.6095123,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 2,
                'jumlah_judul_buku' => 850,
                'jumlah_eksemplar_buku' => 1420,
                'jumlah_koleksi_digital' => 60,
                'luas_gedung' => 65.00,
                'jumlah_pengunjung_bulanan' => 310,
                'status_akreditasi' => StatusAkreditasi::Belum,
                'jam_operasional' => 'Selasa - Minggu, 09:00 - 17:00',
                'status' => StatusVerifikasi::Draft,
                'catatan_verifikasi' => null,
            ],
            [
                'kab_kode' => '3273',
                'npp' => '3273011000000002',
                'nama' => 'Perpustakaan SMAN 3 Bandung',
                'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Belitung No. 8, Merdeka',
                'kecamatan' => 'Sumur Bandung',
                'desa' => 'Merdeka',
                'latitude' => -6.9124321,
                'longitude' => 107.6149876,
                'jumlah_pustakawan' => 3,
                'jumlah_tenaga_teknis' => 2,
                'jumlah_judul_buku' => 4200,
                'jumlah_eksemplar_buku' => 9800,
                'jumlah_koleksi_digital' => 320,
                'luas_gedung' => 280.50,
                'jumlah_pengunjung_bulanan' => 1450,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Jumat, 07:00 - 15:30',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            [
                'kab_kode' => '3273',
                'npp' => '3273011000000003',
                'nama' => 'Perpustakaan Digital Dago Asri',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Ir. H. Juanda No. 112',
                'kecamatan' => 'Coblong',
                'desa' => 'Dago',
                'latitude' => -6.8851200,
                'longitude' => 107.6138400,
                'jumlah_pustakawan' => 2,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 1650,
                'jumlah_eksemplar_buku' => 2900,
                'jumlah_koleksi_digital' => 780,
                'luas_gedung' => 150.00,
                'jumlah_pengunjung_bulanan' => 540,
                'status_akreditasi' => StatusAkreditasi::B,
                'jam_operasional' => 'Senin - Sabtu, 08:30 - 17:00',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            [
                'kab_kode' => '3273',
                'npp' => '3273011000000004',
                'nama' => 'Taman Baca Masyarakat Cibiru Cerdas',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Komunitas',
                'alamat' => 'Jl. Raya Cibiru No. 23',
                'kecamatan' => 'Cibiru',
                'desa' => 'Cipadung',
                'latitude' => -6.9312500,
                'longitude' => 107.7176000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 620,
                'jumlah_eksemplar_buku' => 980,
                'jumlah_koleksi_digital' => 45,
                'luas_gedung' => 48.00,
                'jumlah_pengunjung_bulanan' => 220,
                'status_akreditasi' => StatusAkreditasi::C,
                'jam_operasional' => 'Rabu - Minggu, 09:00 - 16:00',
                'status' => StatusVerifikasi::Revision,
                'catatan_verifikasi' => 'Mohon unggah ulang scan SK Pendirian yang lebih jelas beserta tanda tangan lurah.',
            ],
            [
                'kab_kode' => '3273',
                'npp' => '3273011000000005',
                'nama' => 'Perpustakaan Pusat Institut Teknologi Nusantara',
                'jenis_perpustakaan' => JenisPerpustakaan::PerguruanTinggi,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Ganesha Timur No. 17',
                'kecamatan' => 'Coblong',
                'desa' => 'Lebak Siliwangi',
                'latitude' => -6.8914800,
                'longitude' => 107.6106590,
                'jumlah_pustakawan' => 8,
                'jumlah_tenaga_teknis' => 5,
                'jumlah_judul_buku' => 14500,
                'jumlah_eksemplar_buku' => 32000,
                'jumlah_koleksi_digital' => 4800,
                'luas_gedung' => 1250.00,
                'jumlah_pengunjung_bulanan' => 4200,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Sabtu, 07:30 - 20:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Data lengkap dan dokumen SK telah terverifikasi.',
            ],
            // Jakarta Pusat (3171)
            [
                'kab_kode' => '3171',
                'npp' => '3171011000000006',
                'nama' => 'Perpustakaan Khusus Riset Kebijakan Nasional',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Medan Merdeka Selatan No. 11',
                'kecamatan' => 'Gambir',
                'desa' => 'Gambir',
                'latitude' => -6.1812000,
                'longitude' => 106.8271000,
                'jumlah_pustakawan' => 6,
                'jumlah_tenaga_teknis' => 4,
                'jumlah_judul_buku' => 9200,
                'jumlah_eksemplar_buku' => 18500,
                'jumlah_koleksi_digital' => 3100,
                'luas_gedung' => 620.00,
                'jumlah_pengunjung_bulanan' => 1120,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Jumat, 08:00 - 16:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Terverifikasi oleh Superadmin.',
            ],
            // Kota Yogyakarta (3471)
            [
                'kab_kode' => '3471',
                'npp' => '3471011000000007',
                'nama' => 'Perpustakaan Umum Malioboro Pustaka',
                'jenis_perpustakaan' => JenisPerpustakaan::Umum,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Malioboro No. 89',
                'kecamatan' => 'Danurejan',
                'desa' => 'Suryatmajan',
                'latitude' => -7.7928000,
                'longitude' => 110.3658000,
                'jumlah_pustakawan' => 5,
                'jumlah_tenaga_teknis' => 3,
                'jumlah_judul_buku' => 7600,
                'jumlah_eksemplar_buku' => 15400,
                'jumlah_koleksi_digital' => 1200,
                'luas_gedung' => 480.00,
                'jumlah_pengunjung_bulanan' => 2600,
                'status_akreditasi' => StatusAkreditasi::B,
                'jam_operasional' => 'Setiap Hari, 08:00 - 18:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Dokumen lengkap dan aktif melayani.',
            ],
            // Kota Surabaya (3578)
            [
                'kab_kode' => '3578',
                'npp' => '3578011000000008',
                'nama' => 'Perpustakaan Universitas Pahlawan Timur',
                'jenis_perpustakaan' => JenisPerpustakaan::PerguruanTinggi,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Airlangga No. 4',
                'kecamatan' => 'Gubeng',
                'desa' => 'Airlangga',
                'latitude' => -7.2720000,
                'longitude' => 112.7586000,
                'jumlah_pustakawan' => 10,
                'jumlah_tenaga_teknis' => 6,
                'jumlah_judul_buku' => 21000,
                'jumlah_eksemplar_buku' => 44000,
                'jumlah_koleksi_digital' => 6500,
                'luas_gedung' => 1800.00,
                'jumlah_pengunjung_bulanan' => 5100,
                'status_akreditasi' => StatusAkreditasi::A,
                'jam_operasional' => 'Senin - Sabtu, 07:30 - 21:00',
                'status' => StatusVerifikasi::Verified,
                'catatan_verifikasi' => 'Akreditasi A terkonfirmasi.',
            ],
            // Kota Semarang (3374)
            [
                'kab_kode' => '3374',
                'npp' => '3374011000000009',
                'nama' => 'Perpustakaan SMPN 1 Semarang',
                'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
                'status_kelembagaan' => 'Negeri',
                'alamat' => 'Jl. Ronggolawe No. 4',
                'kecamatan' => 'Semarang Barat',
                'desa' => 'Gisikdrono',
                'latitude' => -6.9825000,
                'longitude' => 110.3912000,
                'jumlah_pustakawan' => 2,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 2800,
                'jumlah_eksemplar_buku' => 6100,
                'jumlah_koleksi_digital' => 180,
                'luas_gedung' => 175.00,
                'jumlah_pengunjung_bulanan' => 890,
                'status_akreditasi' => StatusAkreditasi::B,
                'jam_operasional' => 'Senin - Jumat, 07:00 - 14:30',
                'status' => StatusVerifikasi::Pending,
                'catatan_verifikasi' => null,
            ],
            // Kota Makassar (7371)
            [
                'kab_kode' => '7371',
                'npp' => '7371011000000010',
                'nama' => 'Perpustakaan Swasta Anging Mammiri',
                'jenis_perpustakaan' => JenisPerpustakaan::Khusus,
                'status_kelembagaan' => 'Swasta',
                'alamat' => 'Jl. Penghibur No. 32',
                'kecamatan' => 'Ujung Pandang',
                'desa' => 'Losari',
                'latitude' => -5.1436000,
                'longitude' => 119.4079000,
                'jumlah_pustakawan' => 1,
                'jumlah_tenaga_teknis' => 1,
                'jumlah_judul_buku' => 940,
                'jumlah_eksemplar_buku' => 1600,
                'jumlah_koleksi_digital' => 90,
                'luas_gedung' => 82.00,
                'jumlah_pengunjung_bulanan' => 190,
                'status_akreditasi' => StatusAkreditasi::C,
                'jam_operasional' => 'Senin - Jumat, 09:00 - 16:00',
                'status' => StatusVerifikasi::Suspended,
                'catatan_verifikasi' => 'Ditangguhkan sementara untuk pemutakhiran izin operasional.',
            ],
        ];

        foreach ($samples as $sample) {
            $kabupaten = $kabupatenMap->get($sample['kab_kode']);

            if (! $kabupaten) {
                continue;
            }

            $status = $sample['status'];
            $verifikator = $sample['kab_kode'] === '3273'
                ? ($adminBandung ?? $superadmin)
                : $superadmin;

            $perpustakaan = Perpustakaan::updateOrCreate(
                ['npp' => $sample['npp']],
                [
                    'user_id' => $mitra->id,
                    'provinsi_id' => $kabupaten->provinsi_id,
                    'kabupaten_id' => $kabupaten->id,
                    'nama' => $sample['nama'],
                    'jenis_perpustakaan' => $sample['jenis_perpustakaan'],
                    'status_kelembagaan' => $sample['status_kelembagaan'],
                    'alamat' => $sample['alamat'],
                    'kecamatan' => $sample['kecamatan'],
                    'desa' => $sample['desa'],
                    'latitude' => $sample['latitude'],
                    'longitude' => $sample['longitude'],
                    'jumlah_pustakawan' => $sample['jumlah_pustakawan'],
                    'jumlah_tenaga_teknis' => $sample['jumlah_tenaga_teknis'],
                    'jumlah_judul_buku' => $sample['jumlah_judul_buku'],
                    'jumlah_eksemplar_buku' => $sample['jumlah_eksemplar_buku'],
                    'jumlah_koleksi_digital' => $sample['jumlah_koleksi_digital'],
                    'luas_gedung' => $sample['luas_gedung'],
                    'jumlah_pengunjung_bulanan' => $sample['jumlah_pengunjung_bulanan'],
                    'status_akreditasi' => $sample['status_akreditasi'],
                    'jam_operasional' => $sample['jam_operasional'],
                    'status' => $status,
                    'catatan_verifikasi' => $sample['catatan_verifikasi'],
                    'verified_at' => $status === StatusVerifikasi::Verified ? now()->subDays(2) : null,
                    'verified_by' => $status === StatusVerifikasi::Verified ? $verifikator?->id : null,
                ],
            );

            if ($status !== StatusVerifikasi::Draft && $perpustakaan->verifikasiLogs()->doesntExist()) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $perpustakaan->id,
                    'verifikator_id' => $mitra->id,
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => 'Pengajuan verifikasi awal oleh Mitra.',
                ]);

                if ($status !== StatusVerifikasi::Pending) {
                    VerifikasiLog::create([
                        'perpustakaan_id' => $perpustakaan->id,
                        'verifikator_id' => $verifikator?->id,
                        'status_sebelumnya' => StatusVerifikasi::Pending,
                        'status_sesudahnya' => $status,
                        'catatan' => $sample['catatan_verifikasi'],
                    ]);
                }
            }
        }
    }
}
