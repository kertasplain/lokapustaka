<?php

use App\Enums\StatusAkreditasi;
use App\Models\Perpustakaan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('admin bidang perpustakaan can toggle tpbis and akreditasi badges and filter by badge', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $perpusA = Perpustakaan::factory()->verified()->create([
        'badge_tpbis' => false,
        'badge_akreditasi' => false,
        'status_akreditasi' => StatusAkreditasi::Belum,
    ]);
    Perpustakaan::factory()->verified()->create([
        'badge_tpbis' => false,
        'badge_akreditasi' => false,
    ]);

    $this->actingAs($adminBidang)
        ->patch(route('bidang.verifikasi.badges', $perpusA), [
            'badge_tpbis' => true,
            'tahun_tpbis' => 2025,
            'badge_akreditasi' => true,
            'tahun_akreditasi' => 2026,
            'status_akreditasi' => StatusAkreditasi::A->value,
            'badge_catatan' => 'SK TPBIS 2025 & Akreditasi A 2026.',
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpusA));

    $perpusA->refresh();
    expect($perpusA->badge_tpbis)->toBeTrue();
    expect($perpusA->tahun_tpbis)->toBe(2025);
    expect($perpusA->badge_akreditasi)->toBeTrue();
    expect($perpusA->tahun_akreditasi)->toBe(2026);
    expect($perpusA->status_akreditasi)->toBe(StatusAkreditasi::A);
    expect($perpusA->badge_updated_by)->toBe($adminBidang->id);
    expect($perpusA->badge_updated_at)->not->toBeNull();

    $this->actingAs($adminBidang)
        ->get(route('bidang.verifikasi.index', ['status' => 'semua', 'badge' => 'tpbis']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $perpusA->id)
        );
});

test('mitra cannot update badges and superadmin csv export includes badges and anggota', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $perpus = Perpustakaan::factory()->verified()->create([
        'user_id' => $mitra->id,
        'nama_pengelola' => 'Pengelola Hebat',
        'jumlah_anggota' => 350,
    ]);

    $this->actingAs($mitra)
        ->patch(route('bidang.verifikasi.badges', $perpus), [
            'badge_tpbis' => true,
            'badge_akreditasi' => true,
            'status_akreditasi' => StatusAkreditasi::A->value,
        ])
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)
        ->patch(route('superadmin.perpustakaan.badges', $perpus), [
            'badge_tpbis' => true,
            'tahun_tpbis' => 2024,
            'badge_akreditasi' => false,
            'tahun_akreditasi' => 2023,
            'status_akreditasi' => StatusAkreditasi::B->value,
            'badge_catatan' => 'Audit status TPBIS Superadmin.',
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $perpus));

    expect($perpus->fresh()->badge_tpbis)->toBeTrue();
    expect($perpus->fresh()->tahun_tpbis)->toBe(2024);
    expect($perpus->fresh()->badge_akreditasi)->toBeFalse();
    expect($perpus->fresh()->tahun_akreditasi)->toBeNull();
    expect($perpus->fresh()->status_akreditasi)->toBe(StatusAkreditasi::Belum);

    $csv = $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.export'))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('Nama Pengelola');
    expect($csv)->toContain('Jumlah Anggota');
    expect($csv)->toContain('Sudah TPBIS');
    expect($csv)->toContain('Tahun TPBIS');
    expect($csv)->toContain('Sudah Akreditasi');
    expect($csv)->toContain('Tahun Akreditasi');
    expect($csv)->toContain('2024');
    expect($csv)->toContain('Pengelola Hebat');
    expect($csv)->toContain('350');
});

test('directory panels filter and search by desa or kelurahan name', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    $perpusA = Perpustakaan::factory()->verified()->create([
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
        'nama' => 'PERPUS SAWITAN',
    ]);
    Perpustakaan::factory()->verified()->create([
        'kecamatan' => 'BOROBUDUR',
        'desa' => 'WANUREJO',
        'nama' => 'PERPUS WANUREJO',
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpustakaan.index', ['desa' => 'sawitan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $perpusA->id)
            ->has('desasByKecamatan', 21)
        );

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.perpustakaan.index', ['search' => 'wanurejo']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.desa', 'WANUREJO')
        );

    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->get(route('bidang.verifikasi.index', ['status' => 'semua', 'desa' => 'SAWITAN']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $perpusA->id)
            ->has('desasByKecamatan', 21)
        );
});
