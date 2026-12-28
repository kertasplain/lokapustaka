<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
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

test('admin kabupaten queue scopes to own kabupaten excludes drafts and supports filters', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $surabaya = Kabupaten::where('kode', '3578')->firstOrFail();

    Perpustakaan::factory()->draft()->create(['kabupaten_id' => $bandung->id, 'nama' => 'Draft Bandung']);
    $pendingBandung = Perpustakaan::factory()->pending()->create([
        'kabupaten_id' => $bandung->id,
        'nama' => 'Perpus Pending Bandung',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum,
    ]);
    $verifiedBandung = Perpustakaan::factory()->verified($admin)->create([
        'kabupaten_id' => $bandung->id,
        'nama' => 'Perpus Verified Bandung',
        'jenis_perpustakaan' => JenisPerpustakaan::Sekolah,
    ]);
    Perpustakaan::factory()->pending()->create(['kabupaten_id' => $surabaya->id, 'nama' => 'Perpus Surabaya']);

    $this->actingAs($admin)
        ->get(route('admin.verifikasi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('AdminKabupaten/Verifikasi/Index')
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $pendingBandung->id)
        );

    $this->actingAs($admin)
        ->get(route('admin.verifikasi.index', ['status' => 'semua']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 2)
        );

    $this->actingAs($admin)
        ->get(route('admin.verifikasi.index', [
            'status' => 'semua',
            'jenis' => JenisPerpustakaan::Sekolah->value,
            'search' => 'Verified',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $verifiedBandung->id)
        );
});

test('admin kabupaten can view own kabupaten detail and sk document but gets 403 for other kabupaten', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $surabaya = Kabupaten::where('kode', '3578')->firstOrFail();

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $own = Perpustakaan::factory()->pending()->create([
        'kabupaten_id' => $bandung->id,
        'dokumen_sk_path' => $path,
    ]);
    $other = Perpustakaan::factory()->pending()->create([
        'kabupaten_id' => $surabaya->id,
        'dokumen_sk_path' => $path,
    ]);

    $this->actingAs($admin)->get(route('admin.verifikasi.show', $own))->assertOk();
    $this->actingAs($admin)->get(route('admin.verifikasi.dokumen', $own))->assertOk();

    $this->actingAs($admin)->get(route('admin.verifikasi.show', $other))->assertForbidden();
    $this->actingAs($admin)->get(route('admin.verifikasi.dokumen', $other))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.verifikasi.decide', $other), [
        'keputusan' => StatusVerifikasi::Verified->value,
    ])->assertForbidden();
});

test('admin kabupaten can approve pending library logs action invalidates cache and notifies mitra', function () {
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $perpustakaan = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);

    Cache::put("stats:kabupaten:{$bandung->id}", ['pending' => 99], 600);

    $this->actingAs($admin)
        ->post(route('admin.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Verified->value,
            'catatan' => 'Seluruh dokumen sesuai.',
        ])
        ->assertRedirect(route('admin.verifikasi.show', $perpustakaan))
        ->assertSessionHas('success');

    $perpustakaan->refresh();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Verified);
    expect($perpustakaan->verified_by)->toBe($admin->id);
    expect($perpustakaan->verified_at)->not->toBeNull();
    expect($perpustakaan->catatan_verifikasi)->toBe('Seluruh dokumen sesuai.');
    expect(Cache::has("stats:kabupaten:{$bandung->id}"))->toBeFalse();

    $log = VerifikasiLog::where('perpustakaan_id', $perpustakaan->id)->firstOrFail();
    expect($log->status_sebelumnya)->toBe(StatusVerifikasi::Pending);
    expect($log->status_sesudahnya)->toBe(StatusVerifikasi::Verified);
    expect($log->verifikator_id)->toBe($admin->id);

    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);
});

test('admin kabupaten revision requires catatan clears verified fields and notifies mitra', function () {
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $perpustakaan = Perpustakaan::factory()->verified($admin)->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Revision->value,
            'catatan' => '',
        ])
        ->assertSessionHasErrors('catatan');

    $this->actingAs($admin)
        ->post(route('admin.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Revision->value,
            'catatan' => 'Lampiran SK kurang jelas.',
        ])
        ->assertRedirect(route('admin.verifikasi.show', $perpustakaan))
        ->assertSessionHas('success');

    $perpustakaan->refresh();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Revision);
    expect($perpustakaan->verified_at)->toBeNull();
    expect($perpustakaan->verified_by)->toBeNull();
    expect($perpustakaan->catatan_verifikasi)->toBe('Lampiran SK kurang jelas.');

    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);
});

test('admin kabupaten cannot verify draft library and other roles are forbidden', function () {
    Notification::fake();
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $draft = Perpustakaan::factory()->draft()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.verifikasi.decide', $draft), [
            'keputusan' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect(route('admin.verifikasi.show', $draft))
        ->assertSessionHas('error');

    expect($draft->fresh()->status)->toBe(StatusVerifikasi::Draft);
    Notification::assertNothingSent();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('admin.verifikasi.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)->get(route('admin.verifikasi.index'))->assertForbidden();
});
