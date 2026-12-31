<?php

namespace App\Console\Commands;

use App\Services\MasterJenisCacheService;
use App\Services\SiteSettingCacheService;
use App\Services\WilayahCacheService;
use App\Support\Uppercase;
use Database\Seeders\WilayahSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NormalizeUppercaseDataCommand extends Command
{
    protected $signature = 'sitemo:normalize-uppercase';

    protected $description = 'Seragamkan seluruh data teks yang ada di database menjadi HURUF BESAR SEMUA (kecuali email, password, URL, dan kode sistem).';

    public function handle(
        WilayahCacheService $wilayahCache,
        MasterJenisCacheService $jenisCache,
        SiteSettingCacheService $siteSettingCache,
    ): int {
        $this->info('Menyeragamkan master wilayah dan jenis perpustakaan...');
        $this->callSilent(WilayahSeeder::class);

        $perpustakaanUpdated = 0;
        DB::table('perpustakaans')->orderBy('id')->chunkById(200, function ($rows) use (&$perpustakaanUpdated): void {
            foreach ($rows as $row) {
                $updates = [
                    'npp' => Uppercase::text($row->npp),
                    'nama' => Uppercase::text($row->nama),
                    'status_kelembagaan' => Uppercase::nullableText($row->status_kelembagaan),
                    'nama_pengelola' => Uppercase::nullableText($row->nama_pengelola),
                    'kontak_pengelola' => Uppercase::nullableText($row->kontak_pengelola),
                    'email_pengelola' => Uppercase::lowercaseEmail($row->email_pengelola),
                    'alamat' => Uppercase::text($row->alamat),
                    'kecamatan' => Uppercase::nullableText($row->kecamatan),
                    'desa' => Uppercase::nullableText($row->desa),
                    'kode_pos' => Uppercase::nullableText($row->kode_pos),
                    'jam_operasional' => Uppercase::nullableText($row->jam_operasional),
                    'badge_catatan' => Uppercase::nullableText($row->badge_catatan),
                    'catatan_verifikasi' => Uppercase::nullableText($row->catatan_verifikasi),
                ];

                DB::table('perpustakaans')->where('id', $row->id)->update($updates);
                $perpustakaanUpdated++;
            }
        });

        $usersUpdated = 0;
        DB::table('users')->orderBy('id')->chunkById(200, function ($rows) use (&$usersUpdated): void {
            foreach ($rows as $row) {
                DB::table('users')->where('id', $row->id)->update([
                    'name' => Uppercase::text($row->name),
                    'email' => Uppercase::lowercaseEmail($row->email),
                ]);
                $usersUpdated++;
            }
        });

        $kunjunganUpdated = 0;
        DB::table('kunjungan_bulanans')->orderBy('id')->chunkById(200, function ($rows) use (&$kunjunganUpdated): void {
            foreach ($rows as $row) {
                if ($row->catatan === null) {
                    continue;
                }

                DB::table('kunjungan_bulanans')->where('id', $row->id)->update([
                    'catatan' => Uppercase::nullableText($row->catatan),
                ]);
                $kunjunganUpdated++;
            }
        });

        $logsUpdated = 0;
        DB::table('verifikasi_logs')->orderBy('id')->chunkById(200, function ($rows) use (&$logsUpdated): void {
            foreach ($rows as $row) {
                if ($row->catatan === null) {
                    continue;
                }

                DB::table('verifikasi_logs')->where('id', $row->id)->update([
                    'catatan' => Uppercase::nullableText($row->catatan),
                ]);
                $logsUpdated++;
            }
        });

        $settingsUpdated = 0;
        DB::table('site_settings')->orderBy('id')->get()->each(function ($row) use (&$settingsUpdated): void {
            if (
                in_array($row->key, ['site_logo_path', 'site_favicon_path'], true)
                || str_starts_with((string) $row->key, 'gowa_')
                || str_starts_with((string) $row->key, 'google_auth_')
                || str_starts_with((string) $row->key, 'inlislite_')
                || str_starts_with((string) $row->key, 'public_')
            ) {
                return;
            }

            $value = $row->key === 'kontak_email'
                ? (Uppercase::lowercaseEmail($row->value) ?? '')
                : (Uppercase::text($row->value) ?? '');

            DB::table('site_settings')->where('id', $row->id)->update(['value' => $value]);
            $settingsUpdated++;
        });

        $jenisUpdated = 0;
        DB::table('jenis_perpustakaans')->orderBy('id')->get()->each(function ($row) use (&$jenisUpdated): void {
            DB::table('jenis_perpustakaans')->where('id', $row->id)->update([
                'nama' => Uppercase::text($row->nama),
                'deskripsi' => Uppercase::nullableText($row->deskripsi),
            ]);
            $jenisUpdated++;
        });

        $wilayahCache->forgetAll();
        $jenisCache->forget();
        $siteSettingCache->forget();
        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');

        $this->table(
            ['Tabel', 'Baris Dinormalisasi'],
            [
                ['perpustakaans', $perpustakaanUpdated],
                ['users', $usersUpdated],
                ['kunjungan_bulanans', $kunjunganUpdated],
                ['verifikasi_logs', $logsUpdated],
                ['site_settings', $settingsUpdated],
                ['jenis_perpustakaans', $jenisUpdated],
            ],
        );

        $this->info('Seluruh data teks telah diseragamkan menjadi HURUF BESAR.');

        return self::SUCCESS;
    }
}
