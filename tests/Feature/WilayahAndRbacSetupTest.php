<?php

use App\Enums\UserRole;
use App\Models\Desa;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\MasterJenisPerpustakaan;
use App\Models\Provinsi;
use App\Models\User;
use App\Services\MasterJenisCacheService;
use App\Services\WilayahCacheService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

test('wilayah seeder creates only kabupaten magelang and 21 kecamatans idempotently', function () {
    $this->seed(WilayahSeeder::class);

    expect(Provinsi::count())->toBe(1);
    expect(Kabupaten::count())->toBe(1);
    expect(Kecamatan::count())->toBe(21);
    expect(Desa::count())->toBe(372);
    expect(Desa::where('tipe', 'desa')->count())->toBe(367);
    expect(Desa::where('tipe', 'kelurahan')->count())->toBe(5);
    expect(MasterJenisPerpustakaan::count())->toBe(4);

    $jateng = Provinsi::where('kode', '33')->firstOrFail();
    $magelang = Kabupaten::where('kode', '3308')->firstOrFail();
    $mungkid = Kecamatan::where('kode', '330808')->firstOrFail();

    expect($magelang->nama)->toBe('KABUPATEN MAGELANG');
    expect($magelang->provinsi->is($jateng))->toBeTrue();
    expect($magelang->kecamatans)->toHaveCount(21);
    expect($mungkid->nama)->toBe('MUNGKID');
    expect($mungkid->kabupaten->is($magelang))->toBeTrue();

    $this->seed(WilayahSeeder::class);

    expect(Provinsi::count())->toBe(1);
    expect(Kabupaten::count())->toBe(1);
    expect(Kecamatan::count())->toBe(21);
    expect(Desa::count())->toBe(372);
    expect(MasterJenisPerpustakaan::count())->toBe(4);
});

test('role permission seeder creates 4 roles without admin_kabupaten and default magelang users', function () {
    $this->seed([
        WilayahSeeder::class,
        RolePermissionSeeder::class,
    ]);

    expect(Role::pluck('name')->all())->toEqualCanonicalizing([
        UserRole::Superadmin->value,
        UserRole::AdminBidangPerpustakaan->value,
        UserRole::Pustakawan->value,
        UserRole::Mitra->value,
    ]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $magelang = Kabupaten::where('kode', '3308')->firstOrFail();

    expect($superadmin->role)->toBe(UserRole::Superadmin);
    expect($superadmin->isSuperadmin())->toBeTrue();
    expect($superadmin->can('master.manage'))->toBeTrue();
    expect($superadmin->can('admin-bidang.manage'))->toBeTrue();
    expect($superadmin->can('event.manage'))->toBeTrue();
    expect($superadmin->can('laporan.export'))->toBeTrue();

    expect($adminBidang->role)->toBe(UserRole::AdminBidangPerpustakaan);
    expect($adminBidang->isAdminBidangPerpustakaan())->toBeTrue();
    expect($adminBidang->kabupaten_id)->toBe($magelang->id);
    expect($adminBidang->can('perpustakaan.verify'))->toBeTrue();
    expect($adminBidang->can('dashboard.view-bidang'))->toBeTrue();
    expect($adminBidang->can('master.manage'))->toBeFalse();
    expect($adminBidang->can('event.manage'))->toBeFalse();

    expect($pustakawan->role)->toBe(UserRole::Pustakawan);
    expect($pustakawan->isPustakawan())->toBeTrue();
    expect($pustakawan->kabupaten_id)->toBe($magelang->id);
    expect($pustakawan->can('event.manage'))->toBeTrue();
    expect($pustakawan->can('master.manage'))->toBeFalse();
    expect($pustakawan->can('perpustakaan.verify'))->toBeFalse();

    expect($mitra->role)->toBe(UserRole::Mitra);
    expect($mitra->isMitra())->toBeTrue();
    expect($mitra->can('perpustakaan.create'))->toBeTrue();
    expect($mitra->can('perpustakaan.verify'))->toBeFalse();
    expect($mitra->can('event.manage'))->toBeFalse();

    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(4);
    expect(User::count())->toBe(4);
});

test('user can be created with google id and null password for oauth mitra', function () {
    $this->seed(WilayahSeeder::class);
    $magelang = Kabupaten::where('kode', '3308')->firstOrFail();

    $user = User::factory()->create([
        'google_id' => 'google-oauth-123456',
        'password' => null,
        'kabupaten_id' => $magelang->id,
        'role' => UserRole::Mitra,
    ]);

    expect($user->fresh()->google_id)->toBe('google-oauth-123456');
    expect($user->fresh()->password)->toBeNull();
    expect($user->fresh()->role)->toBe(UserRole::Mitra);
    expect($user->kabupaten->is($magelang))->toBeTrue();
});

test('wilayah cache service returns plain arrays safely with serializable classes disabled', function () {
    $this->seed(WilayahSeeder::class);

    $originalDefault = config('cache.default');
    $originalSerializable = config('cache.serializable_classes');

    try {
        config()->set('cache.default', 'file');
        config()->set('cache.serializable_classes', false);
        Cache::purge('file');
        Cache::store('file')->clear();

        $service = app(WilayahCacheService::class);
        $jenisService = app(MasterJenisCacheService::class);

        $firstKabupaten = $service->getDefaultKabupaten();
        $firstKecamatans = $service->getKecamatans();
        $firstGroupedDesas = $service->getDesasGroupedByKecamatan();
        $firstJenis = $jenisService->all();

        $secondKabupaten = $service->getDefaultKabupaten();
        $secondKecamatans = $service->getKecamatans();
        $secondGroupedDesas = $service->getDesasGroupedByKecamatan();
        $secondJenis = $jenisService->all();

        expect($firstKabupaten)->toBeArray();
        expect($secondKabupaten)->toBe($firstKabupaten);
        expect($secondKabupaten['kode'])->toBe('3308');
        expect($secondKabupaten['nama'])->toBe('KABUPATEN MAGELANG');
        expect($secondKabupaten['provinsi_nama'])->toBe('JAWA TENGAH');

        expect($firstKecamatans)->toBeArray()->toHaveCount(21);
        expect($secondKecamatans)->toBe($firstKecamatans)->toHaveCount(21);
        expect($secondKecamatans[0])->toHaveKeys(['id', 'kabupaten_id', 'kode', 'nama']);

        expect($firstGroupedDesas)->toBeArray()->toHaveCount(21);
        expect($secondGroupedDesas)->toBe($firstGroupedDesas);
        expect($secondGroupedDesas['MUNGKID'])->toHaveCount(16);

        expect($firstJenis)->toBeArray()->toHaveCount(4);
        expect($secondJenis)->toBe($firstJenis);
    } finally {
        Cache::store('file')->clear();
        config()->set('cache.default', $originalDefault);
        config()->set('cache.serializable_classes', $originalSerializable);
        Cache::purge('file');
    }
});
