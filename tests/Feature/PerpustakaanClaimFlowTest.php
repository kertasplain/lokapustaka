<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\PerpustakaanClaimRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\RedirectResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;

test('registration accepts any valid email and supports searching and requesting library claim', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN SMAN 1 MUNTILAN',
        'kecamatan' => 'MUNTILAN',
        'desa' => 'MUNTILAN',
    ]);

    // Search endpoint finds library by lowercase name / desa
    $this->getJson(route('register.perpustakaan.search', ['q' => 'sman 1 muntilan']))
        ->assertOk()
        ->assertJsonFragment([
            'id' => $perpus->id,
            'nama' => 'PERPUSTAKAAN SMAN 1 MUNTILAN',
        ]);

    // Register with non-Gmail email + link to existing library
    $this->post('/register', [
        'name' => 'Pengelola Baru',
        'email' => 'Pengelola.Sekolah@sman1muntilan.sch.id',
        'whatsapp_number' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'hubungkan_perpustakaan' => true,
        'perpustakaan_id' => $perpus->id,
        'catatan_pemohon' => 'kepala perpustakaan sekolah',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $newUser = User::where('email', 'pengelola.sekolah@sman1muntilan.sch.id')->firstOrFail();
    expect($newUser->name)->toBe('PENGELOLA BARU');
    expect($newUser->whatsapp_number)->toBe('6281234567890');

    $claim = PerpustakaanClaimRequest::where('user_id', $newUser->id)->firstOrFail();
    expect($claim->perpustakaan_id)->toBe($perpus->id);
    expect($claim->status)->toBe(PerpustakaanClaimRequest::STATUS_PENDING);
    expect($claim->catatan_pemohon)->toBe('KEPALA PERPUSTAKAAN SEKOLAH');

    // Mark account activated, then before approval new user CANNOT edit the library
    $newUser->markEmailAsVerified();
    $this->actingAs($newUser)->get(route('mitra.perpustakaan.edit', $perpus))->assertForbidden();
});

test('google registration accepts non-gmail google account and creates pending library claim from redirect query', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN SMKN 1 SALAM',
        'kecamatan' => 'SALAM',
        'desa' => 'SALAM',
    ]);

    $googleUser = Mockery::mock(SocialiteUserContract::class);
    $googleUser->shouldReceive('getId')->andReturn('google-school-999');
    $googleUser->shouldReceive('getEmail')->andReturn('Pustakawan@sman1muntilan.sch.id');
    $googleUser->shouldReceive('getName')->andReturn('Pustakawan Sekolah');
    $googleUser->shouldReceive('getNickname')->andReturn('Pustakawan');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));
    $provider->shouldReceive('user')->once()->andReturn($googleUser);

    Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

    $this->get(route('auth.google.redirect', [
        'perpustakaan_id' => $perpus->id,
        'catatan_pemohon' => 'operator perpustakaan',
    ]))->assertRedirect('https://accounts.google.com/o/oauth2/auth');

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('mitra.dashboard'));

    $newUser = User::where('email', 'pustakawan@sman1muntilan.sch.id')->firstOrFail();
    expect($newUser->name)->toBe('PUSTAKAWAN SEKOLAH');
    expect($newUser->google_id)->toBe('google-school-999');

    $claim = PerpustakaanClaimRequest::where('user_id', $newUser->id)->firstOrFail();
    expect($claim->perpustakaan_id)->toBe($perpus->id);
    expect($claim->status)->toBe(PerpustakaanClaimRequest::STATUS_PENDING);
    expect($claim->catatan_pemohon)->toBe('OPERATOR PERPUSTAKAAN');
});

test('admin bidang approves claim granting edit access while blocking tpbis changes and superadmin can approve or reject', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra1 = User::factory()->mitra()->create(['email' => 'mitra1@gmail.com']);
    $mitra1->assignRole('mitra');
    $mitra2 = User::factory()->mitra()->create(['email' => 'mitra2@gmail.com']);
    $mitra2->assignRole('mitra');

    $perpus = Perpustakaan::factory()->verified()->create([
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
        'badge_tpbis' => false,
    ]);

    $claim1 = PerpustakaanClaimRequest::create([
        'user_id' => $mitra1->id,
        'perpustakaan_id' => $perpus->id,
        'status' => PerpustakaanClaimRequest::STATUS_PENDING,
        'catatan_pemohon' => 'PETUGAS 1',
    ]);
    $claim2 = PerpustakaanClaimRequest::create([
        'user_id' => $mitra2->id,
        'perpustakaan_id' => $perpus->id,
        'status' => PerpustakaanClaimRequest::STATUS_PENDING,
        'catatan_pemohon' => 'PETUGAS 2',
    ]);

    // Admin Bidang approves claim1 -> claim2 automatically rejected
    $this->actingAs($adminBidang, 'sanctum')
        ->get(route('bidang.klaim.index'))
        ->assertOk();

    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('bidang.klaim.approve', $claim1), [
            'catatan_reviewer' => 'terverifikasi sebagai pengelola resmi',
        ])
        ->assertRedirect(route('bidang.klaim.index'));

    expect($claim1->fresh()->status)->toBe(PerpustakaanClaimRequest::STATUS_APPROVED);
    expect($claim2->fresh()->status)->toBe(PerpustakaanClaimRequest::STATUS_REJECTED);
    expect($perpus->fresh()->user_id)->toBe($mitra1->id);

    // mitra1 can now edit library details, but TPBIS remains locked
    $this->flushSession();
    $this->actingAs($mitra1, 'sanctum')
        ->put(route('mitra.perpustakaan.update', $perpus), [
            'npp' => $perpus->npp,
            'nama' => 'PERPUSTAKAAN UPDATE MITRA BARU',
            'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
            'alamat' => 'JL. SAWITAN NO. 1',
            'kecamatan' => 'MUNGKID',
            'desa' => 'SAWITAN',
            'jumlah_pustakawan' => 2,
            'jumlah_tenaga_teknis' => 1,
            'jumlah_judul_buku' => 500,
            'jumlah_eksemplar_buku' => 900,
            'jumlah_koleksi_digital' => 10,
            'jumlah_anggota' => 120,
            'jumlah_pengunjung_bulanan' => 80,
            'status_akreditasi' => StatusAkreditasi::B->value,
            'badge_tpbis' => true, // must be ignored!
            'submit_action' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect(route('mitra.perpustakaan.show', $perpus));

    $perpus->refresh();
    expect($perpus->nama)->toBe('PERPUSTAKAAN UPDATE MITRA BARU');
    expect($perpus->badge_tpbis)->toBeFalse();

    // mitra1 cannot call Admin Bidang badge endpoint
    $this->actingAs($mitra1, 'sanctum')
        ->patch(route('bidang.verifikasi.badges', $perpus), [
            'badge_tpbis' => true,
            'badge_akreditasi' => true,
            'status_akreditasi' => StatusAkreditasi::A->value,
        ])
        ->assertForbidden();

    // Superadmin can view and reject/approve another claim
    $perpus2 = Perpustakaan::factory()->verified()->create();
    $claim3 = PerpustakaanClaimRequest::create([
        'user_id' => $mitra2->id,
        'perpustakaan_id' => $perpus2->id,
        'status' => PerpustakaanClaimRequest::STATUS_PENDING,
    ]);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')->get(route('superadmin.klaim.index'))->assertOk();
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.klaim.approve', $claim3))
        ->assertRedirect(route('superadmin.klaim.index'));

    expect($claim3->fresh()->status)->toBe(PerpustakaanClaimRequest::STATUS_APPROVED);
    expect($perpus2->fresh()->user_id)->toBe($mitra2->id);
});

test('accreditation predicate validation rejects belum when sudah akreditasi is enabled', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $perpus = Perpustakaan::factory()->verified()->create();

    $this->actingAs($adminBidang, 'sanctum')
        ->patch(route('bidang.verifikasi.badges', $perpus), [
            'badge_tpbis' => false,
            'badge_akreditasi' => true,
            'tahun_akreditasi' => 2026,
            'status_akreditasi' => StatusAkreditasi::Belum->value,
        ])
        ->assertSessionHasErrors(['status_akreditasi']);
});

test('mitra linking existing library hides add library menu and blocks create endpoint until claim is rejected', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $perpus = Perpustakaan::factory()->verified()->create([
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
    ]);

    // Mitra mendaftar dengan memilih hubungkan perpustakaan (status pending)
    $this->post('/register', [
        'name' => 'Mitra Klaim',
        'email' => 'mitra.klaim.menu@example.com',
        'whatsapp_number' => '081234567891',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'hubungkan_perpustakaan' => true,
        'perpustakaan_id' => $perpus->id,
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $mitraKlaim = User::where('email', 'mitra.klaim.menu@example.com')->firstOrFail();
    $mitraKlaim->markEmailAsVerified();
    $claim = PerpustakaanClaimRequest::where('user_id', $mitraKlaim->id)->firstOrFail();

    $this->actingAs($mitraKlaim, 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authRole.can_create_perpustakaan', false)
            ->where('authRole.has_linked_claim', true)
        );

    $this->actingAs($mitraKlaim, 'sanctum')
        ->get(route('mitra.perpustakaan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authRole.can_create_perpustakaan', false)
        );

    $this->actingAs($mitraKlaim, 'sanctum')
        ->get(route('mitra.perpustakaan.create'))
        ->assertForbidden();

    $this->actingAs($mitraKlaim, 'sanctum')
        ->post(route('mitra.perpustakaan.store'), [
            'npp' => '3308011A0009999',
            'nama' => 'PERPUSTAKAAN BARU DILARANG',
        ])
        ->assertForbidden();

    // Setelah disetujui (approved), menu & akses tambah perpustakaan tetap nonaktif
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('bidang.klaim.approve', $claim))
        ->assertRedirect(route('bidang.klaim.index'));

    $this->flushSession();
    $this->actingAs($mitraKlaim->fresh(), 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authRole.can_create_perpustakaan', false)
            ->where('authRole.has_linked_claim', true)
        );

    $this->actingAs($mitraKlaim->fresh(), 'sanctum')
        ->get(route('mitra.perpustakaan.create'))
        ->assertForbidden();

    // Jika klaim ditolak (rejected) dan tidak ada klaim aktif lain, akses kembali terbuka
    $claim->update(['status' => PerpustakaanClaimRequest::STATUS_REJECTED]);

    $this->flushSession();
    $this->actingAs($mitraKlaim->fresh(), 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authRole.can_create_perpustakaan', true)
            ->where('authRole.has_linked_claim', false)
        );

    $this->actingAs($mitraKlaim->fresh(), 'sanctum')
        ->get(route('mitra.perpustakaan.create'))
        ->assertOk();

    // Mitra tanpa klaim tetap bisa mengakses Tambah Perpustakaan
    $this->flushSession();
    $mitraBiasa = User::factory()->mitra()->create(['email' => 'mitra.biasa@example.com']);
    $mitraBiasa->assignRole('mitra');

    $this->actingAs($mitraBiasa, 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authRole.can_create_perpustakaan', true)
            ->where('authRole.has_linked_claim', false)
        );

    $this->actingAs($mitraBiasa, 'sanctum')
        ->get(route('mitra.perpustakaan.create'))
        ->assertOk();
});

test('mitra dashboard hides claim button when pending or approved and shows rejection notice with reason when rejected', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::factory()->mitra()->create(['email' => 'mitra.claim.cycle@example.com']);
    $mitra->assignRole('mitra');
    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN UJI KLAIM',
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
    ]);

    // 1. Belum ada permohonan -> tombol ajukan tampil
    $this->actingAs($mitra, 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmitClaim', true)
            ->where('latestRejectedClaim', null)
        );

    // 2. Ajukan permohonan -> status pending -> tombol disembunyikan & pengajuan ganda ditolak
    $this->actingAs($mitra, 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus->id,
            'catatan_pemohon' => 'petugas awal',
        ])
        ->assertRedirect(route('mitra.dashboard'));

    $claim = PerpustakaanClaimRequest::where('user_id', $mitra->id)->firstOrFail();

    $this->actingAs($mitra, 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmitClaim', false)
            ->where('latestRejectedClaim', null)
        );

    $this->actingAs($mitra, 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus->id,
        ])
        ->assertSessionHasErrors(['perpustakaan_id']);

    // 3. Admin Bidang menolak dengan alasan -> notifikasi penolakan & alasan tampil, tombol ajukan muncul lagi
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('bidang.klaim.reject', $claim), [
            'catatan_reviewer' => 'bukan pengelola resmi perpustakaan',
        ])
        ->assertRedirect(route('bidang.klaim.index'));

    $this->flushSession();
    $this->actingAs($mitra->fresh(), 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmitClaim', true)
            ->where('latestRejectedClaim.status', PerpustakaanClaimRequest::STATUS_REJECTED)
            ->where('latestRejectedClaim.catatan_reviewer', 'BUKAN PENGELOLA RESMI PERPUSTAKAAN')
        );

    // 4. Ajukan ulang -> banner penolakan hilang, tombol disembunyikan lagi
    $this->actingAs($mitra->fresh(), 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus->id,
            'catatan_pemohon' => 'melampirkan sk pengelola',
        ])
        ->assertRedirect(route('mitra.dashboard'));

    $claim2 = PerpustakaanClaimRequest::where('user_id', $mitra->id)->latest('id')->firstOrFail();

    $this->actingAs($mitra->fresh(), 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmitClaim', false)
            ->where('latestRejectedClaim', null)
        );

    // 5. Admin Bidang menyetujui -> tombol tetap disembunyikan & tidak bisa ajukan lagi
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('bidang.klaim.approve', $claim2))
        ->assertRedirect(route('bidang.klaim.index'));

    $this->flushSession();
    $this->actingAs($mitra->fresh(), 'sanctum')
        ->get(route('mitra.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSubmitClaim', false)
            ->where('latestRejectedClaim', null)
        );

    $this->actingAs($mitra->fresh(), 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus->id,
        ])
        ->assertSessionHasErrors(['perpustakaan_id']);
});
