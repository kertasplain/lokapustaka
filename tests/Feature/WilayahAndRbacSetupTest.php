<?php

use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\Provinsi;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Spatie\Permission\Models\Role;

test('wilayah seeder creates provinces and kabupatens idempotently with valid relations', function () {
    $this->seed(WilayahSeeder::class);

    $provinsiCount = Provinsi::count();
    $kabupatenCount = Kabupaten::count();

    expect($provinsiCount)->toBe(38);
    expect($kabupatenCount)->toBeGreaterThanOrEqual(30);

    $jabar = Provinsi::where('kode', '32')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    expect($jabar->kabupatens)->not->toBeEmpty();
    expect($bandung->provinsi->is($jabar))->toBeTrue();

    $this->seed(WilayahSeeder::class);

    expect(Provinsi::count())->toBe($provinsiCount);
    expect(Kabupaten::count())->toBe($kabupatenCount);
});

test('role permission seeder creates roles permissions and default users idempotently', function () {
    $this->seed([
        WilayahSeeder::class,
        RolePermissionSeeder::class,
    ]);

    expect(Role::count())->toBe(3);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminKabupaten = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    expect($superadmin->role)->toBe(UserRole::Superadmin);
    expect($superadmin->isSuperadmin())->toBeTrue();
    expect($superadmin->hasRole(UserRole::Superadmin->value))->toBeTrue();
    expect($superadmin->can('master.manage'))->toBeTrue();
    expect($superadmin->can('laporan.export'))->toBeTrue();

    expect($adminKabupaten->role)->toBe(UserRole::AdminKabupaten);
    expect($adminKabupaten->isAdminKabupaten())->toBeTrue();
    expect($adminKabupaten->kabupaten_id)->not->toBeNull();
    expect($adminKabupaten->kabupaten)->toBeInstanceOf(Kabupaten::class);
    expect($adminKabupaten->can('perpustakaan.verify'))->toBeTrue();
    expect($adminKabupaten->can('master.manage'))->toBeFalse();

    expect($mitra->role)->toBe(UserRole::Mitra);
    expect($mitra->isMitra())->toBeTrue();
    expect($mitra->can('perpustakaan.create'))->toBeTrue();
    expect($mitra->can('perpustakaan.verify'))->toBeFalse();

    $this->seed(RolePermissionSeeder::class);

    expect(Role::count())->toBe(3);
    expect(User::count())->toBe(3);
});

test('user can be created with google id and null password for oauth mitra', function () {
    $kabupaten = Kabupaten::factory()->create();

    $user = User::factory()->create([
        'google_id' => 'google-oauth-123456',
        'password' => null,
        'kabupaten_id' => $kabupaten->id,
        'role' => UserRole::Mitra,
    ]);

    expect($user->fresh()->google_id)->toBe('google-oauth-123456');
    expect($user->fresh()->password)->toBeNull();
    expect($user->fresh()->role)->toBe(UserRole::Mitra);
    expect($user->kabupaten->is($kabupaten))->toBeTrue();
});
