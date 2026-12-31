<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteSettingCacheService
{
    public const CACHE_KEY = 'site:settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'site_name' => 'SITEMO NPP',
        'instansi_nama' => 'Dinas Perpustakaan dan Kearsipan Kabupaten Magelang',
        'hero_badge' => 'DISPUSPA Kabupaten Magelang — Provinsi Jawa Tengah',
        'hero_title' => 'DATABASE & VERIFIKASI DIREKTORI PERPUSTAKAAN KABUPATEN MAGELANG',
        'hero_description' => 'Platform pendataan mandiri berbasis Nomor Pokok Perpustakaan (NPP) untuk seluruh perpustakaan di 21 kecamatan se-Kabupaten Magelang dengan verifikasi oleh Bidang Perpustakaan DISPUSPA.',
        'pengumuman_mitra' => 'Mohon memperbarui rekap jumlah kunjungan perpustakaan setiap 1 bulan sekali untuk mendukung pelaporan literasi Kabupaten Magelang.',
        'kontak_alamat' => 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kabupaten Magelang, Jawa Tengah',
        'kontak_email' => 'dispuspa@magelangkab.go.id',
        'kontak_telepon' => '(0293) 788240',
        'site_logo_path' => '',
        'site_favicon_path' => '',
        // Top Bar, Navigasi, Tombol Header & Footer
        'public_topbar_text' => 'Portal Resmi Pendataan Perpustakaan Berbasis NPP',
        'public_topbar_wilayah' => 'Kabupaten Magelang',
        'public_nav_beranda' => 'Beranda',
        'public_nav_statistik' => 'Statistik',
        'public_nav_data_npp' => 'Data NPP',
        'public_nav_kalender' => 'Kalender Event',
        'public_btn_masuk' => 'Masuk',
        'public_btn_daftar' => 'Daftar Mitra',
        'public_btn_dashboard' => 'Buka Dashboard',
        'public_footer_copyright' => 'Seluruh hak cipta dilindungi.',
        // Beranda Publik
        'public_hero_cta_google' => 'Masuk / Daftar Mitra (Google)',
        'public_hero_cta_login' => 'Masuk ke Portal',
        'public_hero_cta_directory' => 'Jelajahi Data NPP',
        'public_search_title' => 'Temukan Perpustakaan di Kabupaten Magelang',
        'public_search_subtitle' => 'Pencarian cepat akan membuka hasil lengkap pada halaman Direktori Data NPP.',
        'public_search_placeholder' => 'Cari nama perpustakaan, NPP, atau alamat...',
        'public_search_button' => 'Cari NPP',
        'public_feature_statistik_title' => 'Statistik Perpustakaan',
        'public_feature_statistik_desc' => 'Lihat grafik & tabel sebaran lengkap per jenis perpustakaan, peringkat akreditasi, status TPBIS, SDM, dan seluruh kecamatan.',
        'public_feature_statistik_cta' => 'Buka Statistik',
        'public_feature_npp_title' => 'Direktori Data NPP',
        'public_feature_npp_desc' => 'Telusuri direktori perpustakaan terverifikasi dengan pencarian kata kunci, filter kecamatan, jenis, status TPBIS, peringkat akreditasi, dan profil lengkap.',
        'public_feature_npp_cta' => 'Buka Data NPP',
        'public_alur_title' => 'Alur Pendataan & Verifikasi NPP',
        'public_alur_subtitle' => 'Proses terpadu sesuai standar pendataan Perpustakaan Nasional RI untuk seluruh unit perpustakaan di Kabupaten Magelang.',
        'public_alur_1_title' => 'Pendaftaran Mandiri Mitra',
        'public_alur_1_desc' => 'Pengelola mendaftar secara mandiri atau masuk menggunakan akun Google, melengkapi NPP 15–16 karakter, data pengelola, koleksi, anggota, dan mengunggah SK Pendirian.',
        'public_alur_2_title' => 'Verifikasi, TPBIS & Akreditasi',
        'public_alur_2_desc' => 'Admin Bidang Perpustakaan DISPUSPA memeriksa kelayakan dokumen serta mencatat status Sudah TPBIS dan Sudah Akreditasi beserta tahunnya.',
        'public_alur_3_title' => 'Pembaruan & Rekap Bulanan',
        'public_alur_3_desc' => 'Mitra memperbarui profil koleksi, anggota, serta menginput rekap jumlah kunjungan setiap 1 bulan sekali untuk pelaporan daerah.',
        // Halaman Statistik
        'public_statistik_badge' => 'Statistik Literasi Daerah',
        'public_statistik_title' => 'Statistik Perpustakaan Kabupaten Magelang',
        'public_statistik_desc' => 'Gambaran lengkap sebaran perpustakaan, kelengkapan NPP, jenis kelembagaan, peringkat akreditasi, status TPBIS, SDM, dan koleksi di seluruh kecamatan.',
        'public_statistik_cta' => 'Jelajahi Direktori Data NPP',
        'public_statistik_jenis_title' => 'Berdasarkan Jenis Perpustakaan',
        'public_statistik_jenis_desc' => 'Klik kategori untuk membuka daftar di halaman Data NPP.',
        'public_statistik_akreditasi_title' => 'Peringkat Akreditasi & Status TPBIS',
        'public_statistik_akreditasi_desc' => 'Distribusi peringkat akreditasi seluruh perpustakaan terdata.',
        'public_statistik_kecamatan_title' => 'Sebaran Perpustakaan per Kecamatan',
        'public_statistik_kecamatan_desc' => 'Rekapitulasi lengkap per kecamatan di Kabupaten Magelang. Klik baris atau tombol untuk memfilter direktori Data NPP.',
        // Halaman Direktori Data NPP
        'public_npp_badge' => 'Direktori Resmi',
        'public_npp_title' => 'Direktori Data NPP Kabupaten Magelang',
        'public_npp_desc' => 'Telusuri profil lengkap perpustakaan terverifikasi berdasarkan NPP, nama, alamat, kecamatan, jenis perpustakaan, status TPBIS/Akreditasi, serta peringkat akreditasi.',
        'public_npp_cta' => 'Lihat Statistik Lengkap',
        'public_npp_search_placeholder' => 'Cari nama perpustakaan, NPP, desa, atau alamat...',
        'public_npp_filter_hint' => 'Gunakan filter di atas untuk mempersempit daftar perpustakaan terverifikasi.',
        'public_npp_empty_text' => 'Tidak ditemukan perpustakaan terverifikasi yang sesuai dengan filter pencarian Anda.',
        // Halaman Calendar of Event Publik
        'public_event_badge' => 'Agenda Literasi & Kegiatan',
        'public_event_title' => 'Calendar of Event',
        'public_event_desc' => 'Jadwal kegiatan, pelatihan, lomba, pameran, dan agenda literasi perpustakaan Kabupaten Magelang.',
        'public_event_search_placeholder' => 'Cari nama kegiatan, lokasi, atau penyelenggara...',
        'public_event_upcoming_title' => 'Agenda Akan Datang',
        'public_event_upcoming_desc' => 'Klik agenda untuk melihat detail lengkap.',
        'public_event_empty_text' => 'Belum ada agenda mendatang yang dijadwalkan.',
    ];

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return $this->appendComputedUrls(self::DEFAULTS);
            }

            /** @var array<string, string> $cached */
            $cached = Cache::remember(
                self::CACHE_KEY,
                now()->addHours(12),
                function (): array {
                    $stored = SiteSetting::query()->pluck('value', 'key')->all();
                    $result = self::DEFAULTS;

                    foreach (self::DEFAULTS as $key => $default) {
                        if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                            $result[$key] = (string) $stored[$key];
                        }
                    }

                    return $this->appendComputedUrls($result);
                },
            );

            return $cached;
        } catch (Throwable) {
            return $this->appendComputedUrls(self::DEFAULTS);
        }
    }

    /**
     * @param  array<string, string>  $settings
     * @return array<string, string>
     */
    private function appendComputedUrls(array $settings): array
    {
        $logoPath = ltrim((string) ($settings['site_logo_path'] ?? ''), '/');
        $faviconPath = ltrim((string) ($settings['site_favicon_path'] ?? ''), '/');

        $logoUrl = $logoPath !== '' ? '/storage/'.$logoPath : '';
        $faviconUrl = $faviconPath !== '' ? '/storage/'.$faviconPath : $logoUrl;

        $settings['site_logo_url'] = $logoUrl;
        $settings['site_favicon_url'] = $faviconUrl;

        return $settings;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function updateMany(array $values): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) ($values[$key] ?? '')],
            );
        }

        $this->forget();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
