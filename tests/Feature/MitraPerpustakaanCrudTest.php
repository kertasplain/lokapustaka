<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function validPerpustakaanPayload(array $overrides = []): array
{
    return array_merge([
        'npp' => '3308081234567890',
        'nama' => 'Perpustakaan Cahaya Magelang',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
        'status_kelembagaan' => 'Komunitas',
        'alamat' => 'Jl. Letnan Tukiyat No. 12',
        'kecamatan' => 'Mungkid',
        'desa' => 'Sawitan',
        'latitude' => -7.5892100,
        'longitude' => 110.2206500,
        'jumlah_pustakawan' => 2,
        'jumlah_tenaga_teknis' => 1,
        'jumlah_judul_buku' => 1200,
        'jumlah_eksemplar_buku' => 2500,
        'jumlah_koleksi_digital' => 150,
        'luas_gedung' => 120.5,
        'jumlah_pengunjung_bulanan' => 450,
        'status_akreditasi' => StatusAkreditasi::B->value,
        'jam_operasional' => 'Senin - Sabtu, 08:00 - 16:00',
        'submit_action' => StatusVerifikasi::Draft->value,
    ], $overrides);
}

test('mitra can view index with own records only and create form with 21 magelang kecamatans', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);

    Perpustakaan::factory()->draft()->create(['user_id' => $mitra->id, 'nama' => 'Perpus Milik Saya']);
    $ownPending = Perpustakaan::factory()->pending()->create(['user_id' => $mitra->id, 'nama' => 'Perpus Pending Saya']);
    Perpustakaan::factory()->draft()->create(['user_id' => $otherMitra->id, 'nama' => 'Perpus Orang Lain']);

    $this->actingAs($mitra)
        ->get(route('mitra.perpustakaan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Mitra/Perpustakaan/Index')
            ->has('perpustakaans.data', 2)
        );

    $this->actingAs($mitra)
        ->get(route('mitra.perpustakaan.index', ['status' => 'pending', 'search' => 'Pending']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('perpustakaans.data', 1)
            ->where('perpustakaans.data.0.id', $ownPending->id)
        );

    $this->actingAs($mitra)
        ->get(route('mitra.perpustakaan.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Mitra/Perpustakaan/Form')
            ->has('kecamatans', 21)
            ->where('wilayah', 'KABUPATEN MAGELANG, JAWA TENGAH')
        );
});

test('mitra can store perpustakaan locked to kabupaten magelang as draft or pending', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $magelang = Kabupaten::where('kode', '3308')->firstOrFail();

    $draftResponse = $this->actingAs($mitra)->post(
        route('mitra.perpustakaan.store'),
        validPerpustakaanPayload([
            'npp' => '3308080000000001',
            'submit_action' => StatusVerifikasi::Draft->value,
        ]),
    );

    $draft = Perpustakaan::where('npp', '3308080000000001')->firstOrFail();
    $draftResponse->assertRedirect(route('mitra.perpustakaan.show', $draft));
    expect($draft->status)->toBe(StatusVerifikasi::Draft);
    expect($draft->kabupaten_id)->toBe($magelang->id);
    expect($draft->provinsi_id)->toBe($magelang->provinsi_id);
    expect($draft->dokumen_sk_path)->toBeNull();
    expect(VerifikasiLog::where('perpustakaan_id', $draft->id)->count())->toBe(0);

    $pendingResponse = $this->actingAs($mitra)->post(
        route('mitra.perpustakaan.store'),
        validPerpustakaanPayload([
            'npp' => '3308080000000002',
            'kecamatan' => 'Borobudur',
            'desa' => 'Borobudur',
            'submit_action' => StatusVerifikasi::Pending->value,
            'dokumen_sk' => UploadedFile::fake()->create('sk-pendirian.pdf', 200, 'application/pdf'),
        ]),
    );

    $pending = Perpustakaan::where('npp', '3308080000000002')->firstOrFail();
    $pendingResponse->assertRedirect(route('mitra.perpustakaan.show', $pending));
    expect($pending->status)->toBe(StatusVerifikasi::Pending);
    expect($pending->kecamatan)->toBe('BOROBUDUR');
    expect($pending->dokumen_sk_path)->not->toBeNull();
    Storage::disk('local')->assertExists($pending->dokumen_sk_path);
    expect(VerifikasiLog::where('perpustakaan_id', $pending->id)->count())->toBe(1);
});

test('store validation rejects invalid npp duplicate npp non magelang kecamatan bad file and pending without sk', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    Perpustakaan::factory()->create(['npp' => '3308089999999999']);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), validPerpustakaanPayload([
            'npp' => '12345',
            'kecamatan' => 'Coblong',
            'submit_action' => StatusVerifikasi::Pending->value,
        ]))
        ->assertSessionHasErrors(['npp', 'kecamatan', 'dokumen_sk']);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), validPerpustakaanPayload([
            'npp' => '3308088888881111',
            'kecamatan' => 'Muntilan',
            'desa' => 'Sawitan', // Sawitan belongs to Mungkid, not Muntilan
        ]))
        ->assertSessionHasErrors(['desa']);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), validPerpustakaanPayload([
            'npp' => '3308089999999999',
            'dokumen_sk' => UploadedFile::fake()->create('virus.exe', 100),
        ]))
        ->assertSessionHasErrors(['npp', 'dokumen_sk']);
});

test('mitra can view and download own sk document but cannot access others', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $own = Perpustakaan::factory()->pending()->create(['user_id' => $mitra->id, 'dokumen_sk_path' => $path]);
    $other = Perpustakaan::factory()->pending()->create(['user_id' => $otherMitra->id, 'dokumen_sk_path' => $path]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.show', $own))->assertOk();
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.dokumen', $own))->assertOk();

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.show', $other))->assertForbidden();
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.dokumen', $other))->assertForbidden();
});

test('mitra can update and resubmit revision record update own verified record and cannot edit pending or suspended', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $oldPath = UploadedFile::fake()->create('old.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $revision = Perpustakaan::factory()->revision('Perbaiki file SK.')->create([
        'user_id' => $mitra->id,
        'kecamatan' => 'Mungkid',
        'dokumen_sk_path' => $oldPath,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $revision))->assertOk();

    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $revision), validPerpustakaanPayload([
            'npp' => $revision->npp,
            'nama' => 'Perpustakaan Hasil Revisi',
            'kecamatan' => 'Muntilan',
            'desa' => 'Muntilan',
            'nama_pengelola' => 'Siti Aminah',
            'kontak_pengelola' => '081234560000',
            'email_pengelola' => 'siti@magelang.test',
            'jumlah_anggota' => 275,
            'submit_action' => StatusVerifikasi::Pending->value,
            'dokumen_sk' => UploadedFile::fake()->create('new-sk.pdf', 150, 'application/pdf'),
        ]))
        ->assertRedirect(route('mitra.perpustakaan.show', $revision));

    $revision->refresh();
    expect($revision->nama)->toBe('PERPUSTAKAAN HASIL REVISI');
    expect($revision->kecamatan)->toBe('MUNTILAN');
    expect($revision->nama_pengelola)->toBe('SITI AMINAH');
    expect($revision->jumlah_anggota)->toBe(275);
    expect($revision->status)->toBe(StatusVerifikasi::Pending);
    expect($revision->catatan_verifikasi)->toBeNull();
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($revision->dokumen_sk_path);
    expect(VerifikasiLog::where('perpustakaan_id', $revision->id)->count())->toBe(1);

    $verified = Perpustakaan::factory()->verified()->create([
        'user_id' => $mitra->id,
        'badge_tpbis' => false,
        'badge_akreditasi' => false,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $verified))->assertOk();
    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $verified), validPerpustakaanPayload([
            'npp' => '9999999999999999', // must be ignored on verified update
            'nama' => 'Perpustakaan Update Operasional',
            'nama_pengelola' => 'Pak Hendra',
            'kontak_pengelola' => '081299998888',
            'email_pengelola' => 'hendra@magelang.test',
            'jumlah_judul_buku' => 2222,
            'jumlah_eksemplar_buku' => 4444,
            'jumlah_koleksi_digital' => 333,
            'jumlah_anggota' => 610,
            'badge_tpbis' => true, // must be ignored
            'badge_akreditasi' => true, // must be ignored
            'submit_action' => StatusVerifikasi::Verified->value,
        ]))
        ->assertRedirect(route('mitra.perpustakaan.show', $verified));

    $verified->refresh();
    expect($verified->status)->toBe(StatusVerifikasi::Verified);
    expect($verified->npp)->not->toBe('9999999999999999');
    expect($verified->nama)->toBe('PERPUSTAKAAN UPDATE OPERASIONAL');
    expect($verified->nama_pengelola)->toBe('PAK HENDRA');
    expect($verified->jumlah_judul_buku)->toBe(2222);
    expect($verified->jumlah_anggota)->toBe(610);
    expect($verified->badge_tpbis)->toBeFalse();
    expect($verified->badge_akreditasi)->toBeFalse();

    $pending = Perpustakaan::factory()->pending()->create(['user_id' => $mitra->id]);
    $suspended = Perpustakaan::factory()->suspended()->create(['user_id' => $mitra->id]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $pending))->assertForbidden();
    $this->actingAs($mitra)->put(route('mitra.perpustakaan.update', $pending), validPerpustakaanPayload(['npp' => $pending->npp]))->assertForbidden();
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $suspended))->assertForbidden();
});

test('mitra can soft delete only own draft and non mitra roles are forbidden', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $draft = Perpustakaan::factory()->draft()->create(['user_id' => $mitra->id]);
    $pending = Perpustakaan::factory()->pending()->create(['user_id' => $mitra->id]);

    $this->actingAs($mitra)->delete(route('mitra.perpustakaan.destroy', $pending))->assertForbidden();
    $this->actingAs($mitra)->delete(route('mitra.perpustakaan.destroy', $draft))->assertRedirect(route('mitra.perpustakaan.index'));
    expect(Perpustakaan::find($draft->id))->toBeNull();
    expect(Perpustakaan::withTrashed()->find($draft->id))->not->toBeNull();

    $this->flushSession();
    $this->actingAs($adminBidang)->get(route('mitra.perpustakaan.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)->get(route('mitra.perpustakaan.index'))->assertForbidden();
});
