<?php

use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\Provinsi;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Notifications\StatusVerifikasiPerpustakaanNotification;
use App\Services\WilayahCacheService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('superadmin dashboard caches global stats and refresh cache clears keys', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    Perpustakaan::factory()->verified($superadmin)->create(['kabupaten_id' => $bandung->id]);

    $this->actingAs($superadmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('globalStats.total', 1)
            ->where('globalStats.verified', 1)
        );

    expect(Cache::has('stats:global'))->toBeTrue();

    Cache::put(WilayahCacheService::PROVINSI_KEY, collect(), 600);
    Cache::put(WilayahCacheService::KABUPATEN_KEY, collect(), 600);

    $this->actingAs($superadmin)
        ->post(route('superadmin.dashboard.refresh-cache'))
        ->assertRedirect(route('superadmin.dashboard'))
        ->assertSessionHas('success');

    expect(Cache::has('stats:global'))->toBeFalse();
    expect(Cache::has(WilayahCacheService::PROVINSI_KEY))->toBeFalse();
    expect(Cache::has(WilayahCacheService::KABUPATEN_KEY))->toBeFalse();
});

test('superadmin can audit override delete and export perpustakaan across all regions', function () {
    Storage::fake('local');
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $surabaya = Kabupaten::where('kode', '3578')->firstOrFail();

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $pBandung = Perpustakaan::factory()->verified($superadmin)->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
        'npp' => '3273010000001111',
        'nama' => 'Perpus Bandung Pusat',
        'dokumen_sk_path' => $path,
    ]);
    $pSurabaya = Perpustakaan::factory()->pending()->create([
        'kabupaten_id' => $surabaya->id,
        'npp' => '3578010000002222',
        'nama' => 'Perpus Surabaya Timur',
    ]);

    $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Perpustakaan/Index')
            ->has('perpustakaans.data', 2)
        );

    $this->actingAs($superadmin)->get(route('superadmin.perpustakaan.show', $pBandung))->assertOk();
    $this->actingAs($superadmin)->get(route('superadmin.perpustakaan.dokumen', $pBandung))->assertOk();

    // Suspend requires catatan
    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.override', $pBandung), [
            'keputusan' => StatusVerifikasi::Suspended->value,
            'catatan' => '',
        ])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.override', $pBandung), [
            'keputusan' => StatusVerifikasi::Suspended->value,
            'catatan' => 'Audit dokumen tahunan.',
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $pBandung));

    expect($pBandung->fresh()->status)->toBe(StatusVerifikasi::Suspended);
    expect(VerifikasiLog::where('perpustakaan_id', $pBandung->id)->count())->toBe(1);
    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);

    $exportResponse = $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.export', ['status' => StatusVerifikasi::Pending->value]));

    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))->toContain('text/csv');
    $csv = $exportResponse->streamedContent();
    expect($csv)->toContain('NPP');
    expect($csv)->toContain('3578010000002222');
    expect($csv)->not->toContain('3273010000001111');

    $this->actingAs($superadmin)
        ->delete(route('superadmin.perpustakaan.destroy', $pSurabaya))
        ->assertRedirect(route('superadmin.perpustakaan.index'));

    expect(Perpustakaan::find($pSurabaya->id))->toBeNull();
});

test('superadmin can manage admin kabupaten accounts safely', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $surabaya = Kabupaten::where('kode', '3578')->firstOrFail();
    $medan = Kabupaten::where('kode', '1271')->firstOrFail();

    $this->actingAs($superadmin)
        ->post(route('superadmin.admin-kabupaten.store'), [
            'name' => 'Admin Surabaya',
            'email' => 'admin.sby@sitemo.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'kabupaten_id' => $surabaya->id,
        ])
        ->assertRedirect(route('superadmin.admin-kabupaten.index'));

    $created = User::where('email', 'admin.sby@sitemo.test')->firstOrFail();
    expect($created->role)->toBe(UserRole::AdminKabupaten);
    expect($created->hasRole(UserRole::AdminKabupaten->value))->toBeTrue();
    expect($created->kabupaten_id)->toBe($surabaya->id);
    expect($created->email_verified_at)->not->toBeNull();

    $this->actingAs($superadmin)
        ->put(route('superadmin.admin-kabupaten.update', $created), [
            'name' => 'Admin Medan',
            'email' => 'admin.sby@sitemo.test',
            'kabupaten_id' => $medan->id,
        ])
        ->assertRedirect(route('superadmin.admin-kabupaten.index'));

    expect($created->fresh()->name)->toBe('Admin Medan');
    expect($created->fresh()->kabupaten_id)->toBe($medan->id);

    $this->actingAs($superadmin)
        ->delete(route('superadmin.admin-kabupaten.destroy', $superadmin))
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->delete(route('superadmin.admin-kabupaten.destroy', $created))
        ->assertRedirect(route('superadmin.admin-kabupaten.index'));

    expect(User::find($created->id))->toBeNull();
});

test('superadmin can manage master wilayah and protects referenced records', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $jabar = Provinsi::where('kode', '32')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.provinsi.destroy', $jabar))
        ->assertSessionHas('error');

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.kabupaten.destroy', $bandung))
        ->assertSessionHas('error');

    $this->actingAs($superadmin)
        ->post(route('superadmin.wilayah.provinsi.store'), [
            'kode' => '99',
            'nama' => 'Provinsi Uji',
        ])
        ->assertRedirect(route('superadmin.wilayah.index'));

    $provUji = Provinsi::where('kode', '99')->firstOrFail();

    $this->actingAs($superadmin)
        ->put(route('superadmin.wilayah.provinsi.update', $provUji), [
            'kode' => '99',
            'nama' => 'Provinsi Uji Updated',
        ])
        ->assertRedirect(route('superadmin.wilayah.index'));

    $this->actingAs($superadmin)
        ->post(route('superadmin.wilayah.kabupaten.store'), [
            'provinsi_id' => $provUji->id,
            'kode' => '9901',
            'nama' => 'Kabupaten Uji',
            'tipe' => 'kabupaten',
        ])
        ->assertRedirect(route('superadmin.wilayah.index'));

    $kabUji = Kabupaten::where('kode', '9901')->firstOrFail();

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.kabupaten.destroy', $kabUji))
        ->assertRedirect(route('superadmin.wilayah.index'));

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.provinsi.destroy', $provUji))
        ->assertRedirect(route('superadmin.wilayah.index'));

    expect(Provinsi::find($provUji->id))->toBeNull();
    expect(Kabupaten::find($kabUji->id))->toBeNull();
});

test('non superadmin roles cannot access superadmin routes', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($admin)->get(route('superadmin.perpustakaan.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('superadmin.admin-kabupaten.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('superadmin.wilayah.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('superadmin.perpustakaan.index'))->assertForbidden();
    $this->actingAs($mitra)->get(route('superadmin.admin-kabupaten.index'))->assertForbidden();
    $this->actingAs($mitra)->get(route('superadmin.wilayah.index'))->assertForbidden();
});
