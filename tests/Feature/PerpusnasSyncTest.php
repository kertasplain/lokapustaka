<?php

use App\Enums\StatusAkreditasi;
use App\Models\PerpusnasSyncLog;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Services\PublicPortalService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('superadmin can view perpusnas sync page download template and non superadmin is forbidden', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpusnas-sync.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/PerpusnasSync/Index')
            ->where('config.kabupaten_kode', '3308')
        );

    $template = $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpusnas-sync.template'))
        ->assertOk();
    expect($template->headers->get('content-type'))->toContain('text/csv');
    expect($template->streamedContent())->toContain('NPP');

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.perpusnas-sync.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.perpusnas-sync.index'))->assertForbidden();
});

test('csv import syncs magelang alphanumeric npp preserves local badges and skips other regions', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $csv = implode("\n", [
        'NPP,Nama Perpustakaan,Jenis Perpustakaan,Tahun Berdiri,Alamat,Kecamatan,Desa,Kode Pos,No Telepon,Email,Website,Jumlah Judul,Jumlah Koleksi,Jumlah Anggota,Status Akreditasi',
        '3308081A00000001,Perpus Perpusnas Baru,Perpustakaan Sekolah,2005,Jl. Pemuda No. 1,Kec. MUNGKID,Ds. sawitan,56511,0293788111,perpus@magelang.test,https://perpus.test,1200,3400,450,A',
        '3371011A00000001,Perpus Kota Magelang,Perpustakaan Umum,1990,Jl. Kota,Magelang Utara,Kramat,56111,0293000000,kota@test.id,,500,1000,100,B',
    ]);

    $file = UploadedFile::fake()->createWithContent('direktori-perpusnas.csv', $csv);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.import'), [
            'file' => $file,
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'))
        ->assertSessionHas('success');

    $created = Perpustakaan::where('npp', '3308081A00000001')->firstOrFail();
    expect($created->nama)->toBe('PERPUS PERPUSNAS BARU');
    expect($created->jenisCode())->toBe('sekolah');
    expect($created->kecamatan)->toBe('MUNGKID');
    expect($created->desa)->toBe('SAWITAN');
    expect($created->tahun_berdiri)->toBe(2005);
    expect($created->kode_pos)->toBe('56511');
    expect($created->website)->toBe('https://perpus.test');
    expect($created->sumber_data)->toBe('perpusnas');
    expect($created->perpusnas_synced_at)->not->toBeNull();
    expect($created->status_akreditasi)->toBe(StatusAkreditasi::A);
    expect(Perpustakaan::where('npp', '3371011A00000001')->exists())->toBeFalse();

    $log = PerpusnasSyncLog::latest('id')->firstOrFail();
    expect($log->status)->toBe('partial');
    expect($log->total_dibuat)->toBe(1);
    expect($log->total_dilewati)->toBe(1);

    // Set local badges then re-import same NPP — badges must remain intact
    $created->update([
        'badge_tpbis' => true,
        'badge_akreditasi' => true,
        'badge_catatan' => 'SK Lokal DISPUSPA',
    ]);

    $csvUpdate = implode("\n", [
        'NPP,Nama Perpustakaan,Jumlah Koleksi',
        '3308081A00000001,Perpus Perpusnas Update,5000',
    ]);
    $fileUpdate = UploadedFile::fake()->createWithContent('direktori-update.csv', $csvUpdate);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.import'), [
            'file' => $fileUpdate,
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'));

    $created->refresh();
    expect($created->nama)->toBe('PERPUS PERPUSNAS UPDATE');
    expect($created->jumlah_eksemplar_buku)->toBe(5000);
    expect($created->badge_tpbis)->toBeTrue();
    expect($created->badge_akreditasi)->toBeTrue();
    expect($created->badge_catatan)->toBe('SK Lokal DISPUSPA');
});

test('endpoint sync and artisan command handle json success and http errors cleanly', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    Http::fake([
        'https://data.perpusnas.go.id/api/npp*' => Http::response([
            'data' => [
                [
                    'npp' => '3308021A00000099',
                    'nama_perpustakaan' => 'TBM Borobudur Sync',
                    'jenis' => 'Perpustakaan Umum',
                    'kecamatan' => 'Borobudur',
                    'desa' => 'Borobudur',
                    'jumlah_judul' => 600,
                    'jumlah_koleksi' => 1100,
                    'jumlah_anggota' => 150,
                ],
            ],
        ], 200),
        'https://data.perpusnas.go.id/api/fail*' => Http::response(['message' => 'Server Error'], 500),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.endpoint'), [
            'endpoint_url' => 'https://data.perpusnas.go.id/api/npp',
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'))
        ->assertSessionHas('success');

    expect(Perpustakaan::where('npp', '3308021A00000099')->exists())->toBeTrue();

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.endpoint'), [
            'endpoint_url' => 'https://data.perpusnas.go.id/api/fail',
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'))
        ->assertSessionHas('error');

    expect(PerpusnasSyncLog::latest('id')->firstOrFail()->status)->toBe('failed');

    $this->artisan('perpusnas:sync', ['--url' => 'https://data.perpusnas.go.id/api/npp'])
        ->assertSuccessful();
});

test('html table xls import supports 15 and 16 char npp merges duplicates by completeness and keeps distinct levels separate', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /></head>
<body>
<table>
  <tr>
    <th>Provinsi</th><th>KabKota</th><th>Kecamatan</th><th>Kelurahan</th><th>Id</th><th>Npp</th><th>NPSN</th><th>Lembaga Induk</th><th>Nama</th><th>Jenis</th><th>Subjenis</th><th>Alamat</th><th>Kode Pos</th><th>Telepon</th><th>Email</th><th>Website</th><th>Tahun Berdiri</th><th>Jam Layanan</th><th>Akreditasi Perpus</th><th>Jumlah Judul Koleksi</th><th>Jumlah Eksemplar Koleksi</th><th>Jumlah Anggota</th><th>Updated At</th>
  </tr>
  <tr>
    <td>Jawa Tengah</td><td>Magelang</td><td>Mertoyudan</td><td></td><td>1001</td><td>3308101B0000001</td><td>20307601</td><td>SDN Ambartawang</td><td>Bintang Pustaka</td><td>SEKOLAH</td><td>SD</td><td>Jl. Sarean-Gergunung Ambartawang</td><td>56172</td><td></td><td>sdn@test.id</td><td>0</td><td>1980</td><td>-</td><td>SUDAH</td><td>1200</td><td>3500</td><td>210</td><td>2025-12-01 10:00:00</td>
  </tr>
  <tr>
    <td></td><td></td><td></td><td></td><td>1002</td><td></td><td>20307601</td><td>SD Negeri Ambartawang</td><td>Perpustakaan SDN Ambartawang</td><td>SEKOLAH</td><td>SD</td><td>Jalan Sarean-Gergunung Ambartawang</td><td></td><td>0293555111</td><td></td><td>https://ambartawang.sch.id</td><td>108</td><td>07:00 - 13:00</td><td>BELUM</td><td>0</td><td>0</td><td>0</td><td>2024-01-01 00:00:00</td>
  </tr>
  <tr>
    <td>Jawa Tengah</td><td>Magelang</td><td>Secang</td><td>Secang</td><td>2001</td><td>3308201F01000001</td><td>20307901</td><td>MA Birrul Ummah</td><td>Perpustakaan MA Birrul Ummah</td><td>SEKOLAH</td><td>MA</td><td>Jl. Raya Secang KM 2 No. 15</td><td>56195</td><td>0293777111</td><td>ma@birrul.test</td><td></td><td>2001</td><td>07:00 - 14:00</td><td>BELUM</td><td>900</td><td>1800</td><td>150</td><td>2025-10-01 00:00:00</td>
  </tr>
  <tr>
    <td>Jawa Tengah</td><td>Magelang</td><td>Secang</td><td>Secang</td><td>2002</td><td>3308201E0000002</td><td>20307902</td><td>SMP Birrul Ummah</td><td>Perpustakaan SMP Birrul Ummah</td><td>SEKOLAH</td><td>SMP</td><td>Jl. Raya Secang KM 2 No. 15</td><td>56195</td><td>0293777222</td><td>smp@birrul.test</td><td></td><td>1999</td><td>07:00 - 14:00</td><td>BELUM</td><td>600</td><td>1100</td><td>120</td><td>2025-10-01 00:00:00</td>
  </tr>
  <tr>
    <td>Jawa Tengah</td><td>Magelang</td><td>Muntilan</td><td>Muntilan</td><td>3001</td><td></td><td></td><td>TBM Literasi Muntilan</td><td>TBM Literasi Muntilan</td><td>UMUM</td><td>KOMUNITAS/TBM/LAINNYA</td><td>Jl. Pemuda Muntilan No. 5</td><td>56411</td><td></td><td></td><td></td><td>2021</td><td>09:00 - 16:00</td><td></td><td>300</td><td>450</td><td>40</td><td>2025-11-01 00:00:00</td>
  </tr>
</table>
</body>
</html>
HTML;

    $file = UploadedFile::fake()->createWithContent('Perpustakaan-List.xls', $html);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.import'), [
            'file' => $file,
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'))
        ->assertSessionHas('success');

    $log = PerpusnasSyncLog::latest('id')->firstOrFail();
    expect($log->total_diproses)->toBe(5);
    expect($log->total_dibuat)->toBe(4);
    expect($log->total_dilewati)->toBe(1);
    expect($log->ringkasan)->toContain('Duplikat digabungkan: 1 baris');

    // Duplicate winner keeps official 15-char NPP, disambiguates generic name, backfills empty fields, ignores dirty '0'/'-'/'108'
    $sdn = Perpustakaan::where('npp', '3308101B0000001')->firstOrFail();
    expect($sdn->nama)->toBe('BINTANG PUSTAKA - SDN AMBARTAWANG');
    expect($sdn->sub_jenis_perpustakaan)->toBe('SD');
    expect($sdn->lembaga_induk)->toBe('SDN AMBARTAWANG');
    expect($sdn->kecamatan)->toBe('MERTOYUDAN');
    expect($sdn->kontak_pengelola)->toBe('0293555111');
    expect($sdn->website)->toBe('https://ambartawang.sch.id');
    expect($sdn->jam_operasional)->toBe('07:00 - 13:00');
    expect($sdn->tahun_berdiri)->toBe(1980);
    expect($sdn->jumlah_judul_buku)->toBe(1200);
    expect($sdn->jumlah_eksemplar_buku)->toBe(3500);
    expect($sdn->badge_akreditasi)->toBeTrue();
    expect($sdn->status->value)->toBe('verified');

    // Distinct levels at the exact same address MUST remain separate
    expect(Perpustakaan::where('npp', '3308201F01000001')->exists())->toBeTrue();
    expect(Perpustakaan::where('npp', '3308201E0000002')->exists())->toBeTrue();

    // No-NPP entry gets deterministic NONPP placeholder and Pending status
    $tbm = Perpustakaan::where('npp', 'NONPP0000003001')->firstOrFail();
    expect($tbm->status->value)->toBe('pending');
    expect($tbm->kecamatan)->toBe('MUNTILAN');
    expect($tbm->sub_jenis_perpustakaan)->toBe('KOMUNITAS/TBM/LAINNYA');
    expect($tbm->lembaga_induk)->toBe('TBM LITERASI MUNTILAN');

    // Placeholder header value must be ignored (saved as null)
    $placeholderHtml = <<<'HTML'
<!DOCTYPE html><html><body><table>
  <tr><th>Id</th><th>Npp</th><th>Lembaga Induk</th><th>Nama</th><th>Jenis</th><th>Subjenis</th><th>Kecamatan</th></tr>
  <tr><td>9001</td><td>3308081B9000001</td><td>Lembaga Placeholder</td><td>Perpus Placeholder</td><td>SEKOLAH</td><td>Sub Jenis Perpustakaan</td><td>Muntilan</td></tr>
</table></body></html>
HTML;
    $placeholderFile = UploadedFile::fake()->createWithContent('placeholder.xls', $placeholderHtml);
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpusnas-sync.import'), [
            'file' => $placeholderFile,
            'default_status' => 'verified',
            'only_magelang' => true,
        ])
        ->assertRedirect(route('superadmin.perpusnas-sync.index'));
    $ph = Perpustakaan::where('npp', '3308081B9000001')->firstOrFail();
    expect($ph->sub_jenis_perpustakaan)->toBeNull();
    expect($ph->lembaga_induk)->toBe('LEMBAGA PLACEHOLDER');

    // Verify map points and kecamatan listing include sub_jenis_perpustakaan and lembaga_induk
    $sdn->update(['latitude' => -7.5412345, 'longitude' => 110.2212345]);
    $portal = app(PublicPortalService::class);
    $points = $portal->getMapLibraryPoints();
    $sdnPoint = collect($points)->firstWhere('npp', '3308101B0000001');
    expect($sdnPoint)->not->toBeNull();
    expect($sdnPoint['sub_jenis_perpustakaan'])->toBe('SD');
    expect($sdnPoint['lembaga_induk'])->toBe('SDN AMBARTAWANG');

    $kecData = $portal->getLibrariesByKecamatan('MERTOYUDAN');
    $sdnItem = collect($kecData['groups'])->flatMap(fn (array $g): array => $g['items'])->firstWhere('npp', '3308101B0000001');
    expect($sdnItem)->not->toBeNull();
    expect($sdnItem['sub_jenis_perpustakaan'])->toBe('SD');
    expect($sdnItem['lembaga_induk'])->toBe('SDN AMBARTAWANG');
});

test('artisan command imports real perpusnas magelang xls cleanly with deduplication', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $path = database_path('data/perpusnas-magelang.xls');
    expect(is_file($path))->toBeTrue();

    $this->artisan('perpusnas:sync', ['--file' => $path])
        ->assertSuccessful();

    $log = PerpusnasSyncLog::latest('id')->firstOrFail();
    expect($log->total_diproses)->toBeGreaterThan(1000);
    expect($log->total_dibuat)->toBeGreaterThan(800);
    expect($log->total_dilewati)->toBeGreaterThan(0);
    expect($log->ringkasan)->toContain('Duplikat digabungkan:');
    expect(Perpustakaan::where('sumber_data', 'perpusnas')->count())->toBe($log->total_dibuat);

    // Ensure every imported row has uppercase text fields (email & website remain excluded)
    $hasLowercase = Perpustakaan::query()
        ->get(['nama', 'sub_jenis_perpustakaan', 'lembaga_induk', 'alamat', 'kecamatan', 'desa', 'nama_pengelola', 'status_kelembagaan', 'jam_operasional'])
        ->contains(function (Perpustakaan $p): bool {
            foreach (['nama', 'sub_jenis_perpustakaan', 'lembaga_induk', 'alamat', 'kecamatan', 'desa', 'nama_pengelola', 'status_kelembagaan', 'jam_operasional'] as $field) {
                $val = $p->{$field};
                if ($val !== null && $val !== mb_strtoupper($val, 'UTF-8')) {
                    return true;
                }
            }

            return false;
        });

    expect($hasLowercase)->toBeFalse();
});
