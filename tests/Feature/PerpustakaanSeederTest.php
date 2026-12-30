<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('perpustakaan seeder creates 10 kabupaten magelang libraries idempotently with logs', function () {
    $this->seed(DatabaseSeeder::class);

    $magelang = Kabupaten::where('kode', '3308')->firstOrFail();

    expect(Perpustakaan::count())->toBe(10);
    expect(Perpustakaan::where('kabupaten_id', $magelang->id)->count())->toBe(10);

    foreach (StatusVerifikasi::cases() as $status) {
        expect(Perpustakaan::withStatus($status)->count())->toBeGreaterThanOrEqual(1);
    }

    foreach (JenisPerpustakaan::cases() as $jenis) {
        expect(Perpustakaan::where('jenis_perpustakaan', $jenis->value)->count())->toBeGreaterThanOrEqual(1);
    }

    expect(Perpustakaan::withStatus(StatusVerifikasi::Pending)->count())->toBe(3);
    expect(Perpustakaan::withStatus(StatusVerifikasi::Revision)->count())->toBe(1);
    expect(Perpustakaan::withStatus(StatusVerifikasi::Verified)->count())->toBe(4);

    $logCount = VerifikasiLog::count();
    expect($logCount)->toBeGreaterThan(0);

    $this->seed(DatabaseSeeder::class);

    expect(Perpustakaan::count())->toBe(10);
    expect(VerifikasiLog::count())->toBe($logCount);
});

test('landing page displays kabupaten magelang public stats directory and filters', function () {
    Cache::forget('stats:public');
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('publicStats.total_perpustakaan', 10)
            ->where('publicStats.terverifikasi', 4)
            ->where('publicStats.kecamatan', 21)
            ->where('publicStats.menunggu_verifikasi', 3)
            ->has('publicStats.per_jenis', 4)
            ->has('publicStats.per_kecamatan')
            ->has('directory.data', 4)
            ->has('kecamatans', 21)
        );

    $this->get('/?badge=tpbis')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 3)
        );

    $this->get('/?kecamatan=MUNGKID')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.kecamatan', 'MUNGKID')
        );

    $this->get('/?jenis='.JenisPerpustakaan::PerguruanTinggi->value)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
        );
});
