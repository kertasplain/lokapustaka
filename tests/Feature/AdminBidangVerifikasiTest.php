<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Notifications\StatusVerifikasiPerpustakaanNotification;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('admin bidang queue excludes drafts and supports status jenis kecamatan and search filters', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    Perpustakaan::factory()->draft()->create(['nama' => 'Draft Magelang', 'kecamatan' => 'Mungkid']);
    $pendingMungkid = Perpustakaan::factory()->pending()->create([
        'nama' => 'Perpus Pending Mungkid',
        'kecamatan' => 'Mungkid',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum,
    ]);
    $verifiedBorobudur = Perpustakaan::factory()->verified($adminBidang)->create([
        'nama' => 'Perpus Verified Borobudur',
        'kecamatan' => 'Borobudur',
        'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
    ]);

    $this->actingAs($adminBidang)
        ->get(route('bidang.verifikasi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BidangPerpustakaan/Verifikasi/Index')
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $pendingMungkid->id)
            ->where('statusCounts.pending', 1)
            ->where('statusCounts.verified', 1)
            ->where('statusCounts.revision', 0)
            ->where('statusCounts.suspended', 0)
            ->where('statusCounts.semua', 2)
        );

    $this->actingAs($adminBidang)
        ->get(route('bidang.verifikasi.index', ['status' => 'semua']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 2)
        );

    $this->actingAs($adminBidang)
        ->get(route('bidang.verifikasi.index', [
            'status' => 'semua',
            'kecamatan' => 'Borobudur',
            'jenis' => JenisPerpustakaan::Sekolah->value,
            'search' => 'Verified',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $verifiedBorobudur->id)
        );
});

test('admin bidang can view detail download sk approve revision and notify mitra', function () {
    Storage::fake('local');
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $perpustakaan = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'dokumen_sk_path' => $path,
    ]);

    $this->actingAs($adminBidang)->get(route('bidang.verifikasi.show', $perpustakaan))->assertOk();
    $this->actingAs($adminBidang)->get(route('bidang.verifikasi.dokumen', $perpustakaan))->assertOk();

    Cache::put('stats:bidang', ['pending' => 99], 600);
    Cache::put('stats:public', ['terverifikasi' => 99], 600);

    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Verified->value,
            'catatan' => 'Seluruh dokumen sesuai.',
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpustakaan))
        ->assertSessionHas('success');

    $perpustakaan->refresh();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Verified);
    expect($perpustakaan->verified_by)->toBe($adminBidang->id);
    expect($perpustakaan->verified_at)->not->toBeNull();
    expect(Cache::has('stats:bidang'))->toBeFalse();
    expect(Cache::has('stats:public'))->toBeFalse();

    $log = VerifikasiLog::where('perpustakaan_id', $perpustakaan->id)->firstOrFail();
    expect($log->status_sesudahnya)->toBe(StatusVerifikasi::Verified);

    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);

    // Revision requires catatan
    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Revision->value,
            'catatan' => '',
        ])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Revision->value,
            'catatan' => 'Lampiran SK kurang jelas.',
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpustakaan));

    $perpustakaan->refresh();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Revision);
    expect($perpustakaan->verified_at)->toBeNull();
    expect($perpustakaan->verified_by)->toBeNull();
});

test('admin bidang cannot verify draft library and other roles are forbidden', function () {
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $draft = Perpustakaan::factory()->draft()->create(['user_id' => $mitra->id]);

    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $draft), [
            'keputusan' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $draft))
        ->assertSessionHas('error');

    expect($draft->fresh()->status)->toBe(StatusVerifikasi::Draft);
    Notification::assertNothingSent();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('bidang.verifikasi.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)->get(route('bidang.verifikasi.index'))->assertForbidden();
});
