<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\MasterJenisPerpustakaan;
use App\Models\Perpustakaan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('text inputs are normalized to uppercase while emails codes passwords and websites are preserved', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    // Superadmin creates library with mixed/lowercase text & mixed-case email
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpustakaan.store'), [
            'user_id' => $mitra->id,
            'npp' => '330808ab1234567',
            'nama' => 'perpustakaan harapan bangsa',
            'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
            'status_kelembagaan' => 'komunitas mandiri',
            'nama_pengelola' => 'budi santoso',
            'kontak_pengelola' => '081234567890',
            'email_pengelola' => 'Budi.Santoso@Magelang.Test',
            'alamat' => 'jl. pemuda no. 10, rt 01/rw 02',
            'kecamatan' => 'mungkid',
            'desa' => 'sawitan',
            'jumlah_pustakawan' => 1,
            'jumlah_tenaga_teknis' => 1,
            'jumlah_judul_buku' => 100,
            'jumlah_eksemplar_buku' => 250,
            'jumlah_koleksi_digital' => 10,
            'jumlah_anggota' => 45,
            'jumlah_pengunjung_bulanan' => 80,
            'status_akreditasi' => StatusAkreditasi::B->value,
            'badge_tpbis' => true,
            'badge_akreditasi' => false,
            'badge_catatan' => 'sk tpbis tahun 2026',
            'jam_operasional' => 'senin - jumat, 08:00 - 15:00',
            'status' => StatusVerifikasi::Verified->value,
            'catatan_verifikasi' => 'sudah lengkap dan valid.',
        ])
        ->assertRedirect();

    $perpus = Perpustakaan::where('npp', '330808AB1234567')->firstOrFail();
    expect($perpus->nama)->toBe('PERPUSTAKAAN HARAPAN BANGSA');
    expect($perpus->jenisCode())->toBe('umum');
    expect($perpus->status_kelembagaan)->toBe('KOMUNITAS MANDIRI');
    expect($perpus->nama_pengelola)->toBe('BUDI SANTOSO');
    expect($perpus->email_pengelola)->toBe('budi.santoso@magelang.test');
    expect($perpus->alamat)->toBe('JL. PEMUDA NO. 10, RT 01/RW 02');
    expect($perpus->kecamatan)->toBe('MUNGKID');
    expect($perpus->desa)->toBe('SAWITAN');
    expect($perpus->jam_operasional)->toBe('SENIN - JUMAT, 08:00 - 15:00');
    expect($perpus->badge_catatan)->toBe('SK TPBIS TAHUN 2026');
    expect($perpus->catatan_verifikasi)->toBe('SUDAH LENGKAP DAN VALID.');

    // Lowercase search still finds uppercase record
    $this->get('/?search=harapan%20bangsa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.npp', '330808AB1234567')
        );

    // Custom role code stays snake_case & user name uppercased with lowercase email
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.roles.store'), [
            'name' => 'tim_verifikator',
            'permissions' => ['perpustakaan.view-any', 'perpustakaan.badge'],
        ])
        ->assertRedirect();

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.users.store'), [
            'name' => 'andi wijaya',
            'email' => 'Andi.Wijaya@Sitemo.Test',
            'password' => 'PasswordUnchanged123',
            'password_confirmation' => 'PasswordUnchanged123',
            'role_name' => 'tim_verifikator',
        ])
        ->assertRedirect();

    $user = User::where('email', 'andi.wijaya@sitemo.test')->firstOrFail();
    expect($user->name)->toBe('ANDI WIJAYA');
    expect($user->email)->toBe('andi.wijaya@sitemo.test');
    expect($user->hasRole('tim_verifikator'))->toBeTrue();

    // Admin Bidang badge note uppercased
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->patch(route('bidang.verifikasi.badges', $perpus), [
            'badge_tpbis' => true,
            'badge_akreditasi' => true,
            'status_akreditasi' => StatusAkreditasi::A->value,
            'badge_catatan' => 'nilai akreditasi a dari perpusnas',
        ])
        ->assertRedirect();

    expect($perpus->fresh()->badge_catatan)->toBe('NILAI AKREDITASI A DARI PERPUSNAS');

    // Mitra kunjungan note uppercased
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')
        ->post(route('mitra.perpustakaan.kunjungan.store', $perpus), [
            'tahun' => (int) now()->year,
            'bulan' => (int) now()->month,
            'jumlah_kunjungan' => 250,
            'jumlah_anggota_baru' => 12,
            'catatan' => 'kunjungan ramai saat lomba baca',
        ])
        ->assertRedirect();

    expect($perpus->kunjunganBulanans()->firstOrFail()->catatan)->toBe('KUNJUNGAN RAMAI SAAT LOMBA BACA');

    // Master jenis kode stays lowercase snake_case while nama/deskripsi uppercased
    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.jenis-perpustakaan.store'), [
            'kode' => 'pojok_baca',
            'nama' => 'pojok baca desa',
            'deskripsi' => 'ruang baca mini di balai desa.',
            'urutan' => 6,
            'is_active' => true,
        ])
        ->assertRedirect();

    $jenis = MasterJenisPerpustakaan::where('kode', 'pojok_baca')->firstOrFail();
    expect($jenis->nama)->toBe('POJOK BACA DESA');
    expect($jenis->deskripsi)->toBe('RUANG BACA MINI DI BALAI DESA.');
});

test('normalize uppercase command converts legacy lowercase database rows idempotently', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $perpus = Perpustakaan::factory()->create([
        'nama' => 'perpustakaan lama',
        'alamat' => 'jl. lama no. 5',
        'kecamatan' => 'mungkid',
        'desa' => 'sawitan',
        'email_pengelola' => 'Lama@Test.ID',
        'website' => 'https://example.org/PathCase',
    ]);

    DB::table('site_settings')->updateOrInsert(
        ['key' => 'hero_title'],
        ['value' => 'Judul Lama Campuran', 'created_at' => now(), 'updated_at' => now()],
    );
    DB::table('site_settings')->updateOrInsert(
        ['key' => 'kontak_email'],
        ['value' => 'Info@Magelangkab.Go.Id', 'created_at' => now(), 'updated_at' => now()],
    );

    $this->artisan('sitemo:normalize-uppercase')->assertSuccessful();
    $this->artisan('sitemo:normalize-uppercase')->assertSuccessful();

    $perpus->refresh();
    expect($perpus->nama)->toBe('PERPUSTAKAAN LAMA');
    expect($perpus->alamat)->toBe('JL. LAMA NO. 5');
    expect($perpus->kecamatan)->toBe('MUNGKID');
    expect($perpus->desa)->toBe('SAWITAN');
    expect($perpus->email_pengelola)->toBe('lama@test.id');
    expect($perpus->website)->toBe('https://example.org/PathCase');

    expect(DB::table('site_settings')->where('key', 'hero_title')->value('value'))->toBe('JUDUL LAMA CAMPURAN');
    expect(DB::table('site_settings')->where('key', 'kontak_email')->value('value'))->toBe('info@magelangkab.go.id');
});
