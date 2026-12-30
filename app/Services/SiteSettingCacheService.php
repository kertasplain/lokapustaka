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
        'instansi_nama' => 'DISPUSPA KABUPATEN MAGELANG',
        'hero_badge' => 'DISPUSPA KABUPATEN MAGELANG — PROVINSI JAWA TENGAH',
        'hero_title' => 'DATABASE & VERIFIKASI DIREKTORI PERPUSTAKAAN KABUPATEN MAGELANG',
        'hero_description' => 'PLATFORM PENDATAAN MANDIRI BERBASIS NOMOR POKOK PERPUSTAKAAN (NPP) UNTUK SELURUH PERPUSTAKAAN DI 21 KECAMATAN SE-KABUPATEN MAGELANG DENGAN VERIFIKASI OLEH BIDANG PERPUSTAKAAN DISPUSPA.',
        'pengumuman_mitra' => 'MOHON MEMPERBARUI REKAP JUMLAH KUNJUNGAN PERPUSTAKAAN SETIAP 1 BULAN SEKALI UNTUK MENDUKUNG PELAPORAN LITERASI KABUPATEN MAGELANG.',
        'kontak_alamat' => 'JL. LETNAN TUKIYAT NO. 2, KOTA MUNGKID, KABUPATEN MAGELANG, JAWA TENGAH',
        'kontak_email' => 'dispuspa@magelangkab.go.id',
        'kontak_telepon' => '(0293) 788240',
        'site_logo_path' => '',
        'site_favicon_path' => '',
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
