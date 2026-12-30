<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Services\SiteSettingCacheService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

test('superadmin can create custom role assign permissions and create user with custom role', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    // Protect core role deletion
    $mitraRole = Role::where('name', UserRole::Mitra->value)->firstOrFail();
    $this->actingAs($superadmin)
        ->delete(route('superadmin.roles.destroy', $mitraRole))
        ->assertSessionHas('error');

    // Create custom role
    $this->actingAs($superadmin)
        ->post(route('superadmin.roles.store'), [
            'name' => 'tim_akreditasi',
            'permissions' => ['perpustakaan.view-any', 'perpustakaan.badge', 'dashboard.view-bidang'],
        ])
        ->assertRedirect(route('superadmin.roles.index'));

    $customRole = Role::where('name', 'tim_akreditasi')->firstOrFail();
    expect($customRole->hasPermissionTo('perpustakaan.badge'))->toBeTrue();

    // Create user assigned to custom role (users.role must be null safely)
    $this->actingAs($superadmin)
        ->post(route('superadmin.users.store'), [
            'name' => 'Petugas Akreditasi',
            'email' => 'akreditasi@sitemo.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_name' => 'tim_akreditasi',
        ])
        ->assertRedirect(route('superadmin.users.index'));

    $customUser = User::where('email', 'akreditasi@sitemo.test')->firstOrFail();
    expect($customUser->role)->toBeNull();
    expect($customUser->hasRole('tim_akreditasi'))->toBeTrue();
    expect($customUser->primaryRoleName())->toBe('tim_akreditasi');

    // Custom role with users cannot be deleted
    $this->actingAs($superadmin)
        ->delete(route('superadmin.roles.destroy', $customRole))
        ->assertSessionHas('error');

    // Custom user can access bidang dashboard & badge route, cannot verify or access superadmin
    $perpus = Perpustakaan::factory()->verified()->create();

    $this->flushSession();
    $this->actingAs($customUser)->get(route('dashboard'))->assertRedirect(route('bidang.dashboard'));
    $this->actingAs($customUser)->get(route('bidang.dashboard'))->assertOk();
    $this->actingAs($customUser)->get(route('bidang.verifikasi.index'))->assertOk();
    $this->actingAs($customUser)
        ->patch(route('bidang.verifikasi.badges', $perpus), [
            'badge_tpbis' => false,
            'badge_akreditasi' => true,
            'status_akreditasi' => StatusAkreditasi::A->value,
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpus));

    $this->actingAs($customUser)->get(route('superadmin.roles.index'))->assertForbidden();
    $this->actingAs($customUser)->get(route('superadmin.settings.edit'))->assertForbidden();
});

test('superadmin can create and edit all perpustakaan data and site settings safely cached as array', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.store'), [
            'user_id' => $mitra->id,
            'npp' => '3308088888880001',
            'nama' => 'Perpus Superadmin Baru',
            'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
            'status_kelembagaan' => 'Negeri',
            'nama_pengelola' => 'Rina Kartika',
            'kontak_pengelola' => '081111222233',
            'email_pengelola' => 'rina@magelang.test',
            'alamat' => 'Jl. Pemuda No. 10',
            'kecamatan' => 'Mungkid',
            'desa' => 'Sawitan',
            'jumlah_pustakawan' => 4,
            'jumlah_tenaga_teknis' => 2,
            'jumlah_judul_buku' => 3000,
            'jumlah_eksemplar_buku' => 6500,
            'jumlah_koleksi_digital' => 400,
            'jumlah_anggota' => 520,
            'jumlah_pengunjung_bulanan' => 890,
            'status_akreditasi' => StatusAkreditasi::A->value,
            'badge_tpbis' => true,
            'badge_akreditasi' => true,
            'badge_catatan' => 'Dibuat oleh Superadmin.',
            'status' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect();

    $created = Perpustakaan::where('npp', '3308088888880001')->firstOrFail();
    expect($created->nama_pengelola)->toBe('RINA KARTIKA');
    expect($created->jumlah_anggota)->toBe(520);
    expect($created->badge_tpbis)->toBeTrue();
    expect($created->badge_akreditasi)->toBeTrue();

    $this->actingAs($superadmin)
        ->put(route('superadmin.perpustakaan.update', $created), [
            'user_id' => $mitra->id,
            'npp' => '3308088888880001',
            'nama' => 'Perpus Superadmin Diedit',
            'jenis_perpustakaan' => JenisPerpustakaan::Khusus->value,
            'status_kelembagaan' => 'Swasta',
            'nama_pengelola' => 'Dedi Pratama',
            'kontak_pengelola' => '089999000011',
            'email_pengelola' => 'dedi@magelang.test',
            'alamat' => 'Jl. Magelang - Jogja No. 5',
            'kecamatan' => 'Muntilan',
            'desa' => 'Muntilan',
            'jumlah_pustakawan' => 5,
            'jumlah_tenaga_teknis' => 3,
            'jumlah_judul_buku' => 3500,
            'jumlah_eksemplar_buku' => 7000,
            'jumlah_koleksi_digital' => 500,
            'jumlah_anggota' => 640,
            'jumlah_pengunjung_bulanan' => 950,
            'status_akreditasi' => StatusAkreditasi::B->value,
            'badge_tpbis' => false,
            'badge_akreditasi' => true,
            'status' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $created));

    $created->refresh();
    expect($created->nama)->toBe('PERPUS SUPERADMIN DIEDIT');
    expect($created->kecamatan)->toBe('MUNTILAN');
    expect($created->badge_tpbis)->toBeFalse();
    expect($created->badge_akreditasi)->toBeTrue();

    // Update site settings & verify plain array cache under file driver with serializable_classes=false
    $this->actingAs($superadmin)
        ->put(route('superadmin.settings.update'), [
            'site_name' => 'SITEMO MAGELANG',
            'instansi_nama' => 'DISPUSPA Kab. Magelang',
            'hero_badge' => 'Portal Resmi Literasi Magelang',
            'hero_title' => 'Basis Data Perpustakaan Terpadu Magelang',
            'hero_description' => 'Data perpustakaan lengkap dengan rekap kunjungan bulanan.',
            'pengumuman_mitra' => 'Wajib input kunjungan sebelum tanggal 5 setiap bulan.',
            'kontak_alamat' => 'Kota Mungkid',
            'kontak_email' => 'info@magelangkab.go.id',
            'kontak_telepon' => '(0293) 123456',
        ])
        ->assertRedirect(route('superadmin.settings.edit'));

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('siteSettings.site_name', 'SITEMO MAGELANG')
            ->where('siteSettings.hero_title', 'BASIS DATA PERPUSTAKAAN TERPADU MAGELANG')
        );

    $originalDefault = config('cache.default');
    $originalSerializable = config('cache.serializable_classes');

    try {
        config()->set('cache.default', 'file');
        config()->set('cache.serializable_classes', false);
        Cache::purge('file');
        Cache::store('file')->clear();

        $service = app(SiteSettingCacheService::class);
        $first = $service->all();
        $second = $service->all();

        expect($first)->toBeArray();
        expect($second)->toBe($first);
        expect($second['site_name'])->toBe('SITEMO MAGELANG');
    } finally {
        Cache::store('file')->clear();
        config()->set('cache.default', $originalDefault);
        config()->set('cache.serializable_classes', $originalSerializable);
        Cache::purge('file');
    }
});

test('superadmin pages render cleanly under sanctum guard including roles user counts', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $perpustakaan = Perpustakaan::factory()->verified()->create();

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Roles/Index')
            ->has('roles', 4)
            ->where('roles.0.users_count', 1)
            ->where('roles.1.users_count', 1)
            ->where('roles.2.users_count', 1)
            ->where('roles.3.users_count', 1)
        );

    $this->actingAs($superadmin, 'sanctum')->get(route('superadmin.users.index'))->assertOk();
    $this->actingAs($superadmin, 'sanctum')->get(route('superadmin.settings.edit'))->assertOk();
    $this->actingAs($superadmin, 'sanctum')->get(route('superadmin.perpustakaan.create'))->assertOk();
    $this->actingAs($superadmin, 'sanctum')->get(route('superadmin.perpustakaan.edit', $perpustakaan))->assertOk();
});
