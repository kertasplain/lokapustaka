<?php

namespace Database\Seeders;

use App\Models\Kabupaten;
use App\Models\Provinsi;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $provinsis = [
            ['kode' => '11', 'nama' => 'Aceh'],
            ['kode' => '12', 'nama' => 'Sumatera Utara'],
            ['kode' => '13', 'nama' => 'Sumatera Barat'],
            ['kode' => '14', 'nama' => 'Riau'],
            ['kode' => '15', 'nama' => 'Jambi'],
            ['kode' => '16', 'nama' => 'Sumatera Selatan'],
            ['kode' => '17', 'nama' => 'Bengkulu'],
            ['kode' => '18', 'nama' => 'Lampung'],
            ['kode' => '19', 'nama' => 'Kepulauan Bangka Belitung'],
            ['kode' => '21', 'nama' => 'Kepulauan Riau'],
            ['kode' => '31', 'nama' => 'DKI Jakarta'],
            ['kode' => '32', 'nama' => 'Jawa Barat'],
            ['kode' => '33', 'nama' => 'Jawa Tengah'],
            ['kode' => '34', 'nama' => 'DI Yogyakarta'],
            ['kode' => '35', 'nama' => 'Jawa Timur'],
            ['kode' => '36', 'nama' => 'Banten'],
            ['kode' => '51', 'nama' => 'Bali'],
            ['kode' => '52', 'nama' => 'Nusa Tenggara Barat'],
            ['kode' => '53', 'nama' => 'Nusa Tenggara Timur'],
            ['kode' => '61', 'nama' => 'Kalimantan Barat'],
            ['kode' => '62', 'nama' => 'Kalimantan Tengah'],
            ['kode' => '63', 'nama' => 'Kalimantan Selatan'],
            ['kode' => '64', 'nama' => 'Kalimantan Timur'],
            ['kode' => '65', 'nama' => 'Kalimantan Utara'],
            ['kode' => '71', 'nama' => 'Sulawesi Utara'],
            ['kode' => '72', 'nama' => 'Sulawesi Tengah'],
            ['kode' => '73', 'nama' => 'Sulawesi Selatan'],
            ['kode' => '74', 'nama' => 'Sulawesi Tenggara'],
            ['kode' => '75', 'nama' => 'Gorontalo'],
            ['kode' => '76', 'nama' => 'Sulawesi Barat'],
            ['kode' => '81', 'nama' => 'Maluku'],
            ['kode' => '82', 'nama' => 'Maluku Utara'],
            ['kode' => '91', 'nama' => 'Papua'],
            ['kode' => '92', 'nama' => 'Papua Barat'],
            ['kode' => '93', 'nama' => 'Papua Selatan'],
            ['kode' => '94', 'nama' => 'Papua Tengah'],
            ['kode' => '95', 'nama' => 'Papua Pegunungan'],
            ['kode' => '96', 'nama' => 'Papua Barat Daya'],
        ];

        $provinsiMap = [];
        foreach ($provinsis as $provinsi) {
            $model = Provinsi::updateOrCreate(
                ['kode' => $provinsi['kode']],
                ['nama' => $provinsi['nama']],
            );
            $provinsiMap[$provinsi['kode']] = $model->id;
        }

        $kabupatens = [
            // Sumatera Utara
            ['provinsi_kode' => '12', 'kode' => '1271', 'nama' => 'Kota Medan', 'tipe' => 'kota'],
            ['provinsi_kode' => '12', 'kode' => '1207', 'nama' => 'Kabupaten Deli Serdang', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '12', 'kode' => '1275', 'nama' => 'Kota Binjai', 'tipe' => 'kota'],
            // DKI Jakarta
            ['provinsi_kode' => '31', 'kode' => '3171', 'nama' => 'Kota Jakarta Pusat', 'tipe' => 'kota'],
            ['provinsi_kode' => '31', 'kode' => '3172', 'nama' => 'Kota Jakarta Utara', 'tipe' => 'kota'],
            ['provinsi_kode' => '31', 'kode' => '3173', 'nama' => 'Kota Jakarta Barat', 'tipe' => 'kota'],
            ['provinsi_kode' => '31', 'kode' => '3174', 'nama' => 'Kota Jakarta Selatan', 'tipe' => 'kota'],
            ['provinsi_kode' => '31', 'kode' => '3175', 'nama' => 'Kota Jakarta Timur', 'tipe' => 'kota'],
            ['provinsi_kode' => '31', 'kode' => '3101', 'nama' => 'Kabupaten Kepulauan Seribu', 'tipe' => 'kabupaten'],
            // Jawa Barat
            ['provinsi_kode' => '32', 'kode' => '3201', 'nama' => 'Kabupaten Bogor', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '32', 'kode' => '3204', 'nama' => 'Kabupaten Bandung', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '32', 'kode' => '3271', 'nama' => 'Kota Bogor', 'tipe' => 'kota'],
            ['provinsi_kode' => '32', 'kode' => '3273', 'nama' => 'Kota Bandung', 'tipe' => 'kota'],
            ['provinsi_kode' => '32', 'kode' => '3275', 'nama' => 'Kota Bekasi', 'tipe' => 'kota'],
            ['provinsi_kode' => '32', 'kode' => '3276', 'nama' => 'Kota Depok', 'tipe' => 'kota'],
            // Jawa Tengah
            ['provinsi_kode' => '33', 'kode' => '3322', 'nama' => 'Kabupaten Semarang', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '33', 'kode' => '3371', 'nama' => 'Kota Magelang', 'tipe' => 'kota'],
            ['provinsi_kode' => '33', 'kode' => '3372', 'nama' => 'Kota Surakarta', 'tipe' => 'kota'],
            ['provinsi_kode' => '33', 'kode' => '3374', 'nama' => 'Kota Semarang', 'tipe' => 'kota'],
            // DI Yogyakarta
            ['provinsi_kode' => '34', 'kode' => '3402', 'nama' => 'Kabupaten Bantul', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '34', 'kode' => '3404', 'nama' => 'Kabupaten Sleman', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '34', 'kode' => '3471', 'nama' => 'Kota Yogyakarta', 'tipe' => 'kota'],
            // Jawa Timur
            ['provinsi_kode' => '35', 'kode' => '3515', 'nama' => 'Kabupaten Sidoarjo', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '35', 'kode' => '3573', 'nama' => 'Kota Malang', 'tipe' => 'kota'],
            ['provinsi_kode' => '35', 'kode' => '3578', 'nama' => 'Kota Surabaya', 'tipe' => 'kota'],
            // Banten
            ['provinsi_kode' => '36', 'kode' => '3603', 'nama' => 'Kabupaten Tangerang', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '36', 'kode' => '3671', 'nama' => 'Kota Tangerang', 'tipe' => 'kota'],
            ['provinsi_kode' => '36', 'kode' => '3673', 'nama' => 'Kota Serang', 'tipe' => 'kota'],
            ['provinsi_kode' => '36', 'kode' => '3674', 'nama' => 'Kota Tangerang Selatan', 'tipe' => 'kota'],
            // Bali
            ['provinsi_kode' => '51', 'kode' => '5103', 'nama' => 'Kabupaten Badung', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '51', 'kode' => '5171', 'nama' => 'Kota Denpasar', 'tipe' => 'kota'],
            // Kalimantan Timur
            ['provinsi_kode' => '64', 'kode' => '6471', 'nama' => 'Kota Balikpapan', 'tipe' => 'kota'],
            ['provinsi_kode' => '64', 'kode' => '6472', 'nama' => 'Kota Samarinda', 'tipe' => 'kota'],
            // Sulawesi Selatan
            ['provinsi_kode' => '73', 'kode' => '7306', 'nama' => 'Kabupaten Gowa', 'tipe' => 'kabupaten'],
            ['provinsi_kode' => '73', 'kode' => '7371', 'nama' => 'Kota Makassar', 'tipe' => 'kota'],
        ];

        foreach ($kabupatens as $kabupaten) {
            Kabupaten::updateOrCreate(
                ['kode' => $kabupaten['kode']],
                [
                    'provinsi_id' => $provinsiMap[$kabupaten['provinsi_kode']],
                    'nama' => $kabupaten['nama'],
                    'tipe' => $kabupaten['tipe'],
                ],
            );
        }
    }
}
