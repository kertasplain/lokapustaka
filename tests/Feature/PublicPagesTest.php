<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Services\PublicPortalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('statistik page renders standalone analytics across all 21 kecamatans and caches plain scalar array', function () {
    Cache::forget('stats:public');
    $this->seed(DatabaseSeeder::class);

    $expectedPeriode = KunjunganBulanan::namaBulan((int) now()->month).' '.now()->year;

    $this->get(route('statistik.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Statistik')
            ->where('publicStats.total_perpustakaan', 10)
            ->where('publicStats.terverifikasi', 4)
            ->where('publicStats.kecamatan', 21)
            ->where('publicStats.periode_bulan_ini', $expectedPeriode)
            ->where('publicStats.kunjungan_bulan_ini', 7000)
            ->where('publicStats.pelapor_bulan_ini', 2)
            ->where('publicStats.anggota_baru_bulan_ini', 48)
            ->has('publicStats.per_jenis', 4)
            ->has('publicStats.per_akreditasi', 3)
            ->has('publicStats.semua_kecamatan', 21)
            ->where('publicStats.badge_tpbis', 3)
        );

    $originalDefault = config('cache.default');
    $originalSerializable = config('cache.serializable_classes');

    try {
        config()->set('cache.default', 'file');
        config()->set('cache.serializable_classes', false);
        Cache::purge('file');
        Cache::store('file')->clear();

        $service = app(PublicPortalService::class);
        $first = $service->getPublicStats();
        $second = $service->getPublicStats();

        expect($first)->toBeArray();
        expect($second)->toBe($first);
        expect($second['semua_kecamatan'])->toHaveCount(21);
        expect($second['per_akreditasi'])->toHaveCount(3);
    } finally {
        Cache::store('file')->clear();
        config()->set('cache.default', $originalDefault);
        config()->set('cache.serializable_classes', $originalSerializable);
        Cache::purge('file');
    }
});

test('data npp page shows only verified libraries and supports combined filters', function () {
    Cache::forget('stats:public');
    $this->seed(DatabaseSeeder::class);

    $this->get(route('data-npp.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DataNpp')
            ->where('directory.total', 4)
            ->has('kecamatans', 21)
            ->has('jenisOptions', 4)
            ->has('akreditasiOptions', 3)
        );

    // Lowercase search matches uppercase record including desa name
    $this->get(route('data-npp.index', ['search' => 'sawitan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.desa', 'SAWITAN')
            ->has('desasByKecamatan', 21)
        );

    // Dedicated desa filter matches exact desa/kelurahan case-insensitively
    $this->get(route('data-npp.index', ['desa' => 'sumberrejo']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.npp', '3308111000000004')
        );

    // Filter by kecamatan + desa + jenis + badge + akreditasi
    $this->get(route('data-npp.index', [
        'kecamatan' => 'MERTOYUDAN',
        'desa' => 'SUMBERREJO',
        'jenis' => JenisPerpustakaan::PerguruanTinggi->value,
        'badge' => 'akreditasi',
        'akreditasi' => StatusAkreditasi::A->value,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.npp', '3308111000000004')
        );

    // Draft / Pending / Suspended records must never appear in Data NPP directory
    $pending = Perpustakaan::where('status', 'pending')->firstOrFail();
    $this->get(route('data-npp.index', ['search' => $pending->npp]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 0)
        );
});

test('welcome page renders cleanly alongside standalone statistik and data npp routes', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get(route('welcome'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('publicStats.total_perpustakaan', 10)
            ->where('publicStats.terverifikasi', 4)
        );
});

test('statistik page exposes valid magelang library coordinates and filters out null or outlier rows', function () {
    Cache::forget('stats:public');
    Cache::forget(PublicPortalService::MAP_POINTS_CACHE_KEY);
    $this->seed(DatabaseSeeder::class);

    Perpustakaan::query()->update(['latitude' => null, 'longitude' => null]);

    $valid = Perpustakaan::factory()->create([
        'nama' => 'PERPUS VALID MUNGKID',
        'kecamatan' => 'MUNGKID',
        'latitude' => -7.5836000,
        'longitude' => 110.2367000,
        'status' => 'verified',
    ]);

    Perpustakaan::factory()->create([
        'nama' => 'PERPUS OUTLIER JAKARTA',
        'kecamatan' => 'MUNGKID',
        'latitude' => -6.2000000,
        'longitude' => 106.8200000,
        'status' => 'verified',
    ]);

    $this->get(route('statistik.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Statistik')
            ->has('libraryPoints', 1)
            ->where('libraryPoints.0.id', $valid->id)
            ->where('libraryPoints.0.nama', 'PERPUS VALID MUNGKID')
            ->where('libraryPoints.0.lat', -7.5836)
            ->where('libraryPoints.0.lng', 110.2367)
        );

    $originalDefault = config('cache.default');
    $originalSerializable = config('cache.serializable_classes');

    try {
        config()->set('cache.default', 'file');
        config()->set('cache.serializable_classes', false);
        Cache::purge('file');
        Cache::store('file')->clear();

        $service = app(PublicPortalService::class);
        $first = $service->getMapLibraryPoints();
        $second = $service->getMapLibraryPoints();

        expect($first)->toHaveCount(1);
        expect($second)->toBe($first);
    } finally {
        Cache::store('file')->clear();
        config()->set('cache.default', $originalDefault);
        config()->set('cache.serializable_classes', $originalSerializable);
        Cache::purge('file');
    }
});

test('kecamatan perpustakaan endpoint returns libraries grouped by jenis with full detail fields', function () {
    $this->seed(DatabaseSeeder::class);

    $this->getJson(route('statistik.kecamatan-perpustakaan'))
        ->assertOk()
        ->assertJson([
            'kecamatan' => '',
            'total' => 0,
            'groups' => [],
        ]);

    $response = $this->getJson(route('statistik.kecamatan-perpustakaan', ['kecamatan' => 'mertoyudan']))
        ->assertOk()
        ->assertJsonStructure([
            'kecamatan',
            'total',
            'groups' => [
                '*' => [
                    'value',
                    'label',
                    'total',
                    'items' => [
                        '*' => [
                            'id',
                            'npp',
                            'nama',
                            'jenis_perpustakaan',
                            'jenis_label',
                            'status',
                            'status_label',
                            'jumlah_judul_buku',
                            'alamat',
                        ],
                    ],
                ],
            ],
        ]);

    $data = $response->json();
    $expectedCount = Perpustakaan::query()
        ->whereRaw('UPPER(kecamatan) = ?', ['MERTOYUDAN'])
        ->count();

    expect($expectedCount)->toBeGreaterThan(0);
    expect($data['total'])->toBe($expectedCount);

    $sumGroups = array_sum(array_column($data['groups'], 'total'));
    expect($sumGroups)->toBe($expectedCount);
});
