<?php

use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Models\Kecamatan;
use App\Models\Perpustakaan;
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
    Perpustakaan::factory()->verified($superadmin)->create(['kecamatan' => 'Mungkid']);

    $this->actingAs($superadmin)
        ->get(route('superadmin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('globalStats.total', 1)
            ->where('globalStats.verified', 1)
            ->where('globalStats.total_kecamatan', 21)
            ->where('globalStats.total_admin_bidang', 1)
            ->where('globalStats.total_pustakawan', 1)
            ->has('inlisliteSummary')
            ->where('rekapMagelang.total', 1)
            ->where('rekapMagelang.verified', 1)
            ->where('rekapMagelang.total_kecamatan', 21)
            ->has('eventSummary')
            ->missing('inlisliteSummary.ssh_host')
            ->missing('inlisliteSummary.ssh_password')
            ->missing('inlisliteSummary.ssh_private_key')
            ->missing('inlisliteSummary.db_password')
        );

    expect(Cache::has('stats:global'))->toBeTrue();
    expect(Cache::has('stats:rekap-magelang'))->toBeTrue();

    Cache::put(WilayahCacheService::KABUPATEN_KEY, ['id' => 1], 600);
    Cache::put(WilayahCacheService::KECAMATAN_KEY, [], 600);
    Cache::put('stats:bidang', [], 600);
    Cache::put('stats:public', [], 600);

    $this->actingAs($superadmin)
        ->post(route('superadmin.dashboard.refresh-cache'))
        ->assertRedirect(route('superadmin.dashboard'))
        ->assertSessionHas('success');

    expect(Cache::has('stats:global'))->toBeFalse();
    expect(Cache::has('stats:bidang'))->toBeFalse();
    expect(Cache::has('stats:public'))->toBeFalse();
    expect(Cache::has(WilayahCacheService::KABUPATEN_KEY))->toBeFalse();
    expect(Cache::has(WilayahCacheService::KECAMATAN_KEY))->toBeFalse();
});

test('superadmin can audit override delete and export magelang perpustakaan', function () {
    Storage::fake('local');
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $pMungkid = Perpustakaan::factory()->verified($superadmin)->create([
        'user_id' => $mitra->id,
        'kecamatan' => 'Mungkid',
        'npp' => '3308080000001111',
        'nama' => 'Perpus Mungkid Pusat',
        'dokumen_sk_path' => $path,
    ]);
    $pMuntilan = Perpustakaan::factory()->pending()->create([
        'kecamatan' => 'Muntilan',
        'npp' => '3308070000002222',
        'nama' => 'Perpus Muntilan Timur',
    ]);

    $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Perpustakaan/Index')
            ->has('perpustakaans.data', 2)
        );

    $this->actingAs($superadmin)->get(route('superadmin.perpustakaan.show', $pMungkid))->assertOk();
    $this->actingAs($superadmin)->get(route('superadmin.perpustakaan.dokumen', $pMungkid))->assertOk();

    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.override', $pMungkid), [
            'keputusan' => StatusVerifikasi::Suspended->value,
            'catatan' => '',
        ])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.override', $pMungkid), [
            'keputusan' => StatusVerifikasi::Suspended->value,
            'catatan' => 'Audit dokumen tahunan.',
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $pMungkid));

    expect($pMungkid->fresh()->status)->toBe(StatusVerifikasi::Suspended);
    expect(VerifikasiLog::where('perpustakaan_id', $pMungkid->id)->count())->toBe(1);
    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);

    $exportResponse = $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.export', ['status' => StatusVerifikasi::Pending->value]));

    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))->toContain('text/csv');
    $csv = $exportResponse->streamedContent();
    expect($csv)->toContain('NPP');
    expect($csv)->toContain('3308070000002222');
    expect($csv)->not->toContain('3308080000001111');

    $this->actingAs($superadmin)
        ->delete(route('superadmin.perpustakaan.destroy', $pMuntilan))
        ->assertRedirect(route('superadmin.perpustakaan.index'));

    expect(Perpustakaan::find($pMuntilan->id))->toBeNull();
});

test('superadmin can manage admin bidang perpustakaan accounts safely', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)
        ->post(route('superadmin.admin-bidang.store'), [
            'name' => 'Admin Bidang 2',
            'email' => 'bidang2@sitemo.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect(route('superadmin.admin-bidang.index'));

    $created = User::where('email', 'bidang2@sitemo.test')->firstOrFail();
    expect($created->role)->toBe(UserRole::AdminBidangPerpustakaan);
    expect($created->hasRole(UserRole::AdminBidangPerpustakaan->value))->toBeTrue();
    expect($created->email_verified_at)->not->toBeNull();

    $this->actingAs($superadmin)
        ->put(route('superadmin.admin-bidang.update', $created), [
            'name' => 'Admin Bidang Diperbarui',
            'email' => 'bidang2@sitemo.test',
        ])
        ->assertRedirect(route('superadmin.admin-bidang.index'));

    expect($created->fresh()->name)->toBe('ADMIN BIDANG DIPERBARUI');

    $this->actingAs($superadmin)
        ->delete(route('superadmin.admin-bidang.destroy', $superadmin))
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->delete(route('superadmin.admin-bidang.destroy', $created))
        ->assertRedirect(route('superadmin.admin-bidang.index'));

    expect(User::find($created->id))->toBeNull();
});

test('superadmin can manage master kecamatan and protects referenced records', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mungkid = Kecamatan::where('kode', '330808')->firstOrFail();
    Perpustakaan::factory()->create(['kecamatan' => 'Mungkid']);

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.kecamatan.destroy', $mungkid))
        ->assertSessionHas('error');

    $this->actingAs($superadmin)
        ->post(route('superadmin.wilayah.kecamatan.store'), [
            'kode' => '330899',
            'nama' => 'Kecamatan Uji',
        ])
        ->assertRedirect(route('superadmin.wilayah.index', ['tab' => 'kecamatan']));

    $kecUji = Kecamatan::where('kode', '330899')->firstOrFail();

    $this->actingAs($superadmin)
        ->put(route('superadmin.wilayah.kecamatan.update', $kecUji), [
            'kode' => '330899',
            'nama' => 'Kecamatan Uji Baru',
        ])
        ->assertRedirect(route('superadmin.wilayah.index', ['tab' => 'kecamatan']));

    expect($kecUji->fresh()->nama)->toBe('KECAMATAN UJI BARU');

    $this->actingAs($superadmin)
        ->delete(route('superadmin.wilayah.kecamatan.destroy', $kecUji))
        ->assertRedirect(route('superadmin.wilayah.index', ['tab' => 'kecamatan']));

    expect(Kecamatan::find($kecUji->id))->toBeNull();
});

test('non superadmin roles cannot access superadmin routes', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang)->get(route('superadmin.perpustakaan.index'))->assertForbidden();
    $this->actingAs($adminBidang)->get(route('superadmin.admin-bidang.index'))->assertForbidden();
    $this->actingAs($adminBidang)->get(route('superadmin.wilayah.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('superadmin.perpustakaan.index'))->assertForbidden();
    $this->actingAs($mitra)->get(route('superadmin.admin-bidang.index'))->assertForbidden();
    $this->actingAs($mitra)->get(route('superadmin.wilayah.index'))->assertForbidden();
});
