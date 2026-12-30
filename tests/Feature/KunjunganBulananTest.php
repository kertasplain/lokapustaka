<?php

use App\Enums\UserRole;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('mitra can upsert monthly visit recap sync visitor count and see dashboard reminder', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $perpustakaan = Perpustakaan::factory()->verified()->create([
        'user_id' => $mitra->id,
        'jumlah_pengunjung_bulanan' => 10,
    ]);

    $tahun = (int) now()->year;
    $bulan = (int) now()->month;

    $this->actingAs($mitra)
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('mitraStats.belum_rekap_bulan_ini', 1)
            ->has('belumRekapList', 1)
        );

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.kunjungan.store', $perpustakaan), [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'jumlah_kunjungan' => 420,
            'jumlah_anggota_baru' => 18,
            'catatan' => 'Rekap awal bulan.',
        ])
        ->assertRedirect(route('mitra.perpustakaan.show', $perpustakaan));

    expect(KunjunganBulanan::where('perpustakaan_id', $perpustakaan->id)->count())->toBe(1);
    expect($perpustakaan->fresh()->jumlah_pengunjung_bulanan)->toBe(420);

    // Upsert same month updates existing row instead of duplicating
    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.kunjungan.store', $perpustakaan), [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'jumlah_kunjungan' => 560,
            'jumlah_anggota_baru' => 25,
            'catatan' => 'Revisi akhir bulan.',
        ])
        ->assertRedirect(route('mitra.perpustakaan.show', $perpustakaan));

    expect(KunjunganBulanan::where('perpustakaan_id', $perpustakaan->id)->count())->toBe(1);
    expect($perpustakaan->fresh()->jumlah_pengunjung_bulanan)->toBe(560);

    $this->actingAs($mitra)
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('mitraStats.belum_rekap_bulan_ini', 0)
            ->where('mitraStats.total_kunjungan_bulan_ini', 560)
        );

    $rekap = KunjunganBulanan::where('perpustakaan_id', $perpustakaan->id)->firstOrFail();
    $this->actingAs($mitra)
        ->delete(route('mitra.perpustakaan.kunjungan.destroy', [$perpustakaan, $rekap]))
        ->assertRedirect(route('mitra.perpustakaan.show', $perpustakaan));

    expect(KunjunganBulanan::find($rekap->id))->toBeNull();
});

test('mitra cannot manage visit recaps for another mitras library and superadmin can', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $otherPerpus = Perpustakaan::factory()->verified()->create(['user_id' => $otherMitra->id]);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.kunjungan.store', $otherPerpus), [
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'jumlah_kunjungan' => 99,
        ])
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.kunjungan.store', $otherPerpus), [
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'jumlah_kunjungan' => 777,
            'jumlah_anggota_baru' => 30,
            'catatan' => 'Input audit Superadmin.',
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $otherPerpus));

    expect($otherPerpus->fresh()->jumlah_pengunjung_bulanan)->toBe(777);

    $rekap = KunjunganBulanan::where('perpustakaan_id', $otherPerpus->id)->firstOrFail();
    $this->actingAs($superadmin)
        ->delete(route('superadmin.perpustakaan.kunjungan.destroy', [$otherPerpus, $rekap]))
        ->assertRedirect(route('superadmin.perpustakaan.show', $otherPerpus));

    expect(KunjunganBulanan::find($rekap->id))->toBeNull();
});
