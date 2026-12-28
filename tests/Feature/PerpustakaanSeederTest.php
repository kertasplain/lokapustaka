<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

test('perpustakaan seeder creates 10 diverse sample libraries idempotently with logs', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Perpustakaan::count())->toBe(10);

    foreach (StatusVerifikasi::cases() as $status) {
        expect(Perpustakaan::withStatus($status)->count())->toBeGreaterThanOrEqual(1);
    }

    foreach (JenisPerpustakaan::cases() as $jenis) {
        expect(Perpustakaan::where('jenis_perpustakaan', $jenis->value)->count())->toBeGreaterThanOrEqual(1);
    }

    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    expect(Perpustakaan::forKabupaten($bandung->id)->withStatus(StatusVerifikasi::Pending)->count())->toBe(2);
    expect(Perpustakaan::forKabupaten($bandung->id)->withStatus(StatusVerifikasi::Revision)->count())->toBe(1);
    expect(Perpustakaan::forKabupaten($bandung->id)->withStatus(StatusVerifikasi::Verified)->count())->toBe(1);

    $logCount = VerifikasiLog::count();
    expect($logCount)->toBeGreaterThan(0);

    $this->seed(DatabaseSeeder::class);

    expect(Perpustakaan::count())->toBe(10);
    expect(VerifikasiLog::count())->toBe($logCount);
});

test('landing page displays public stats matching seeded data', function () {
    Cache::forget('stats:public');
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('publicStats.total_perpustakaan', 10)
            ->where('publicStats.terverifikasi', 4)
            ->where('publicStats.provinsi', 38)
        );
});
