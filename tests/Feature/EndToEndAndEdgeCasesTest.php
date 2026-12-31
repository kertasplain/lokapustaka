<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Notifications\StatusVerifikasiPerpustakaanNotification;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;

function makeE2eLibraryPayload(array $overrides = []): array
{
    return array_merge([
        'npp' => '3308085555555555',
        'nama' => 'Perpustakaan E2E Magelang',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
        'status_kelembagaan' => 'Komunitas',
        'alamat' => 'Jl. Letnan Tukiyat No. 10',
        'kecamatan' => 'Mungkid',
        'desa' => 'Sawitan',
        'latitude' => -7.5892100,
        'longitude' => 110.2206500,
        'jumlah_pustakawan' => 3,
        'jumlah_tenaga_teknis' => 2,
        'jumlah_judul_buku' => 2500,
        'jumlah_eksemplar_buku' => 5000,
        'jumlah_koleksi_digital' => 400,
        'luas_gedung' => 250.75,
        'jumlah_pengunjung_bulanan' => 800,
        'status_akreditasi' => StatusAkreditasi::B->value,
        'jam_operasional' => 'Senin - Sabtu, 08:00 - 17:00',
        'submit_action' => StatusVerifikasi::Draft->value,
    ], $overrides);
}

test('full multi-role verification lifecycle works end to end for kabupaten magelang', function () {
    Storage::fake('local');
    Notification::fake();

    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    // 1. Mitra registers/logs in via Google OAuth
    $googleUser = Mockery::mock(SocialiteUserContract::class);
    $googleUser->shouldReceive('getId')->andReturn('google-e2e-001');
    $googleUser->shouldReceive('getEmail')->andReturn('e2e.mitra@gmail.com');
    $googleUser->shouldReceive('getName')->andReturn('Pengelola E2E');
    $googleUser->shouldReceive('getNickname')->andReturn('Pengelola E2E');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('mitra.dashboard'));

    $mitra = User::where('email', 'e2e.mitra@gmail.com')->firstOrFail();

    // 2. Mitra creates draft without SK
    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), makeE2eLibraryPayload())
        ->assertRedirect();

    $perpustakaan = Perpustakaan::where('npp', '3308085555555555')->firstOrFail();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Draft);

    // 3. Mitra updates draft and submits pending with SK PDF
    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $perpustakaan), makeE2eLibraryPayload([
            'submit_action' => StatusVerifikasi::Pending->value,
            'dokumen_sk' => UploadedFile::fake()->create('sk-e2e.pdf', 150, 'application/pdf'),
        ]))
        ->assertRedirect(route('mitra.perpustakaan.show', $perpustakaan));

    $perpustakaan->refresh();
    $originalSkPath = $perpustakaan->dokumen_sk_path;
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Pending);
    Storage::disk('local')->assertExists($originalSkPath);

    // 4. Admin Bidang Perpustakaan reviews queue, downloads SK, requests revision
    $this->flushSession();
    $this->actingAs($adminBidang)
        ->get(route('bidang.verifikasi.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $perpustakaan->id)
        );

    $this->actingAs($adminBidang)->get(route('bidang.verifikasi.dokumen', $perpustakaan))->assertOk();

    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Revision->value,
            'catatan' => 'Perbarui nama sesuai SK.',
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpustakaan));

    expect($perpustakaan->fresh()->status)->toBe(StatusVerifikasi::Revision);
    Notification::assertSentTo($mitra, StatusVerifikasiPerpustakaanNotification::class);

    // 5. Mitra edits & resubmits pending WITHOUT re-uploading SK
    $this->flushSession();
    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $perpustakaan), makeE2eLibraryPayload([
            'nama' => 'Perpustakaan E2E Magelang Resmi',
            'submit_action' => StatusVerifikasi::Pending->value,
        ]))
        ->assertRedirect(route('mitra.perpustakaan.show', $perpustakaan));

    $perpustakaan->refresh();
    expect($perpustakaan->status)->toBe(StatusVerifikasi::Pending);
    expect($perpustakaan->dokumen_sk_path)->toBe($originalSkPath);
    expect($perpustakaan->catatan_verifikasi)->toBeNull();

    // 6. Admin Bidang approves
    $this->flushSession();
    $this->actingAs($adminBidang)
        ->post(route('bidang.verifikasi.decide', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Verified->value,
            'catatan' => 'Lengkap dan sesuai.',
        ])
        ->assertRedirect(route('bidang.verifikasi.show', $perpustakaan));

    expect($perpustakaan->fresh()->status)->toBe(StatusVerifikasi::Verified);

    // 7. Mitra can update own verified record data but cannot delete verified record
    $this->flushSession();
    $this->actingAs($mitra)
        ->get(route('mitra.perpustakaan.show', $perpustakaan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('perpustakaan.can_edit', true)
            ->where('perpustakaan.can_delete', false)
        );
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $perpustakaan))->assertOk();
    $this->actingAs($mitra)->delete(route('mitra.perpustakaan.destroy', $perpustakaan))->assertForbidden();

    // 8. Superadmin suspends during audit & exports CSV
    $this->flushSession();
    $this->actingAs($superadmin)
        ->post(route('superadmin.perpustakaan.override', $perpustakaan), [
            'keputusan' => StatusVerifikasi::Suspended->value,
            'catatan' => 'Audit tahunan DISPUSPA.',
        ])
        ->assertRedirect(route('superadmin.perpustakaan.show', $perpustakaan));

    $csv = $this->actingAs($superadmin)
        ->get(route('superadmin.perpustakaan.export', ['status' => StatusVerifikasi::Suspended->value]))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('3308085555555555');
    expect($csv)->toContain('PERPUSTAKAAN E2E MAGELANG RESMI');

    $statuses = VerifikasiLog::query()
        ->where('perpustakaan_id', $perpustakaan->id)
        ->orderBy('id')
        ->pluck('status_sesudahnya')
        ->map(fn (StatusVerifikasi $s): string => $s->value)
        ->all();

    expect($statuses)->toBe(['pending', 'revision', 'pending', 'verified', 'suspended']);
    Notification::assertSentToTimes($mitra, StatusVerifikasiPerpustakaanNotification::class, 3);
});

test('mitra crud invalidates global public and bidang stats caches', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $seedCaches = function (): void {
        Cache::put('stats:global', ['total' => 99], 600);
        Cache::put('stats:public', ['total_perpustakaan' => 99], 600);
        Cache::put('stats:bidang', ['pending' => 99], 600);
    };

    $seedCaches();
    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), makeE2eLibraryPayload(['npp' => '3308086666666666']))
        ->assertRedirect();

    $record = Perpustakaan::where('npp', '3308086666666666')->firstOrFail();
    expect(Cache::has('stats:global'))->toBeFalse();
    expect(Cache::has('stats:public'))->toBeFalse();
    expect(Cache::has('stats:bidang'))->toBeFalse();

    $seedCaches();
    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $record), makeE2eLibraryPayload([
            'npp' => '3308086666666666',
            'kecamatan' => 'Borobudur',
            'desa' => 'Borobudur',
        ]))
        ->assertRedirect();

    expect(Cache::has('stats:global'))->toBeFalse();
    expect(Cache::has('stats:public'))->toBeFalse();
    expect(Cache::has('stats:bidang'))->toBeFalse();

    $seedCaches();
    $this->actingAs($mitra)
        ->delete(route('mitra.perpustakaan.destroy', $record))
        ->assertRedirect();

    expect(Cache::has('stats:global'))->toBeFalse();
    expect(Cache::has('stats:public'))->toBeFalse();
    expect(Cache::has('stats:bidang'))->toBeFalse();
});

test('public registration healthcheck and sanctum api user endpoint work properly', function () {
    $this->get('/up')->assertOk();
    $this->getJson('/api/user')->assertUnauthorized();

    $this->post('/register', [
        'name' => 'Mitra Register',
        'email' => 'register.mitra@gmail.com',
        'whatsapp_number' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $registered = User::where('email', 'register.mitra@gmail.com')->firstOrFail();
    expect($registered->role)->toBe(UserRole::Mitra);
    expect($registered->hasRole(UserRole::Mitra->value))->toBeTrue();
    expect($registered->whatsapp_number)->toBe('6281234567890');
    expect($registered->email_verified_at)->toBeNull();
    expect(Hash::check(User::DEFAULT_MITRA_PASSWORD, (string) $registered->password))->toBeTrue();

    // Sebelum aktivasi, akses dashboard dialihkan ke halaman aktivasi WhatsApp
    $this->get(route('mitra.dashboard'))->assertRedirect(route('verification.notice'));

    // Setelah aktivasi, dashboard dapat diakses
    $registered->markEmailAsVerified();
    $this->actingAs($registered->fresh())->get(route('mitra.dashboard'))->assertOk();

    Sanctum::actingAs($registered);
    $this->getJson('/api/user')->assertForbidden();

    $superadmin = User::factory()->superadmin()->create([
        'email' => 'superadmin.api@sitemo.test',
    ]);
    Sanctum::actingAs($superadmin);
    $this->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('email', 'superadmin.api@sitemo.test');
});

test('mitra and admin bidang dashboards return accurate stats', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    Perpustakaan::factory()->draft()->create(['user_id' => $mitra->id]);
    Perpustakaan::factory()->pending()->create(['user_id' => $mitra->id]);
    Perpustakaan::factory()->revision()->create(['user_id' => $mitra->id]);
    Perpustakaan::factory()->verified($adminBidang)->create(['user_id' => $mitra->id]);
    Perpustakaan::factory()->pending()->create(['user_id' => $otherMitra->id]);
    Perpustakaan::factory()->suspended()->create(['user_id' => $otherMitra->id]);

    $this->actingAs($mitra)
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('mitraStats.total', 4)
            ->where('mitraStats.draft', 1)
            ->where('mitraStats.pending', 1)
            ->where('mitraStats.revision', 1)
            ->where('mitraStats.verified', 1)
        );

    Cache::forget('stats:bidang');

    $this->flushSession();
    $this->actingAs($adminBidang)
        ->get(route('bidang.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bidangStats.total_pengajuan', 5)
            ->where('bidangStats.pending', 2)
            ->where('bidangStats.revision', 1)
            ->where('bidangStats.verified', 1)
            ->where('bidangStats.suspended', 1)
        );

    expect(Cache::has('stats:bidang'))->toBeTrue();
});

test('missing sk returns 404 guests redirect notification mail renders and admin bidang update guards work', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $this->get(route('mitra.perpustakaan.index'))->assertRedirect(route('login'));
    $this->get(route('bidang.verifikasi.index'))->assertRedirect(route('login'));
    $this->get(route('superadmin.perpustakaan.index'))->assertRedirect(route('login'));

    $library = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'dokumen_sk_path' => null,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.dokumen', $library))->assertNotFound();
    $this->flushSession();
    $this->actingAs($adminBidang)->get(route('bidang.verifikasi.dokumen', $library))->assertNotFound();
    $this->flushSession();
    $this->actingAs($superadmin)->get(route('superadmin.perpustakaan.dokumen', $library))->assertNotFound();

    $notification = new StatusVerifikasiPerpustakaanNotification($library, StatusVerifikasi::Revision, 'Lampirkan SK terbaru.');
    $mail = $notification->toMail($mitra);
    expect($mail->subject)->toContain($library->nama);
    expect(implode(' ', $mail->introLines))->toContain($library->npp);
    expect(implode(' ', $mail->introLines))->toContain('Perlu Revisi');
    expect(implode(' ', $mail->introLines))->toContain('Lampirkan SK terbaru.');
    expect($mail->actionUrl)->toBe(route('mitra.perpustakaan.show', $library));

    $this->actingAs($superadmin)
        ->put(route('superadmin.admin-bidang.update', $mitra), [
            'name' => 'Hack',
            'email' => $mitra->email,
        ])
        ->assertNotFound();

    $oldHash = $adminBidang->password;
    $this->actingAs($superadmin)
        ->put(route('superadmin.admin-bidang.update', $adminBidang), [
            'name' => 'Admin Bidang Tetap',
            'email' => $adminBidang->email,
            'password' => '',
        ])
        ->assertRedirect(route('superadmin.admin-bidang.index'));

    expect($adminBidang->fresh()->password)->toBe($oldHash);

    $this->actingAs($superadmin)
        ->put(route('superadmin.admin-bidang.update', $adminBidang), [
            'name' => 'Admin Bidang Baru',
            'email' => $adminBidang->email,
            'password' => 'newpassword99',
            'password_confirmation' => 'newpassword99',
        ])
        ->assertRedirect(route('superadmin.admin-bidang.index'));

    expect(Hash::check('newpassword99', $adminBidang->fresh()->password))->toBeTrue();
});
