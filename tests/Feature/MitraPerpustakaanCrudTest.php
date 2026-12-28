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

function validPerpustakaanPayload(Kabupaten $kabupaten, array $overrides = []): array
{
    return array_merge([
        'npp' => '3273011234567890',
        'nama' => 'Perpustakaan Cahaya Ilmu',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum->value,
        'status_kelembagaan' => 'Komunitas',
        'provinsi_id' => $kabupaten->provinsi_id,
        'kabupaten_id' => $kabupaten->id,
        'alamat' => 'Jl. Braga No. 12',
        'kecamatan' => 'Sumur Bandung',
        'desa' => 'Braga',
        'latitude' => -6.9174639,
        'longitude' => 107.6191228,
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

test('mitra can view index with own records only and create form', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);

    $ownDraft = Perpustakaan::factory()->draft()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
        'nama' => 'Perpus Milik Saya',
    ]);
    $ownPending = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
        'nama' => 'Perpus Pending Saya',
    ]);
    Perpustakaan::factory()->draft()->create([
        'user_id' => $otherMitra->id,
        'kabupaten_id' => $bandung->id,
        'nama' => 'Perpus Orang Lain',
    ]);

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
            ->has('provinsis', 38)
        );

    expect($ownDraft->exists)->toBeTrue();
});

test('mitra can store perpustakaan as draft without sk and as pending with sk file', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $draftResponse = $this->actingAs($mitra)->post(
        route('mitra.perpustakaan.store'),
        validPerpustakaanPayload($bandung, [
            'npp' => '3273010000000001',
            'submit_action' => StatusVerifikasi::Draft->value,
        ]),
    );

    $draft = Perpustakaan::where('npp', '3273010000000001')->firstOrFail();
    $draftResponse->assertRedirect(route('mitra.perpustakaan.show', $draft));
    expect($draft->status)->toBe(StatusVerifikasi::Draft);
    expect($draft->dokumen_sk_path)->toBeNull();
    expect(VerifikasiLog::where('perpustakaan_id', $draft->id)->count())->toBe(0);

    $pendingResponse = $this->actingAs($mitra)->post(
        route('mitra.perpustakaan.store'),
        validPerpustakaanPayload($bandung, [
            'npp' => '3273010000000002',
            'submit_action' => StatusVerifikasi::Pending->value,
            'dokumen_sk' => UploadedFile::fake()->create('sk-pendirian.pdf', 200, 'application/pdf'),
        ]),
    );

    $pending = Perpustakaan::where('npp', '3273010000000002')->firstOrFail();
    $pendingResponse->assertRedirect(route('mitra.perpustakaan.show', $pending));
    expect($pending->status)->toBe(StatusVerifikasi::Pending);
    expect($pending->dokumen_sk_path)->not->toBeNull();
    Storage::disk('local')->assertExists($pending->dokumen_sk_path);
    expect(VerifikasiLog::where('perpustakaan_id', $pending->id)->count())->toBe(1);
});

test('store validation rejects invalid npp duplicate npp mismatched wilayah bad file and pending without sk', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $surabaya = Kabupaten::where('kode', '3578')->firstOrFail();

    Perpustakaan::factory()->create([
        'kabupaten_id' => $bandung->id,
        'npp' => '3273019999999999',
    ]);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), validPerpustakaanPayload($bandung, [
            'npp' => '12345',
            'kabupaten_id' => $surabaya->id,
            'submit_action' => StatusVerifikasi::Pending->value,
        ]))
        ->assertSessionHasErrors(['npp', 'kabupaten_id', 'dokumen_sk']);

    $this->actingAs($mitra)
        ->post(route('mitra.perpustakaan.store'), validPerpustakaanPayload($bandung, [
            'npp' => '3273019999999999',
            'dokumen_sk' => UploadedFile::fake()->create('virus.exe', 100),
        ]))
        ->assertSessionHasErrors(['npp', 'dokumen_sk']);
});

test('mitra can view and download own sk document but cannot access others', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $otherMitra = User::factory()->mitra()->create();
    $otherMitra->assignRole(UserRole::Mitra->value);

    $path = UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $own = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
        'dokumen_sk_path' => $path,
    ]);
    $other = Perpustakaan::factory()->pending()->create([
        'user_id' => $otherMitra->id,
        'kabupaten_id' => $bandung->id,
        'dokumen_sk_path' => $path,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.show', $own))->assertOk();
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.dokumen', $own))->assertOk();

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.show', $other))->assertForbidden();
    $this->actingAs($mitra)->get(route('mitra.perpustakaan.dokumen', $other))->assertForbidden();
});

test('mitra can update and resubmit revision record and cannot edit pending or verified record', function () {
    Storage::fake('local');
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();

    $oldPath = UploadedFile::fake()->create('old.pdf', 100, 'application/pdf')->store('dokumen_sk', 'local');
    $revision = Perpustakaan::factory()->revision('Perbaiki file SK.')->create([
        'user_id' => $mitra->id,
        'provinsi_id' => $bandung->provinsi_id,
        'kabupaten_id' => $bandung->id,
        'dokumen_sk_path' => $oldPath,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $revision))->assertOk();

    $this->actingAs($mitra)
        ->put(route('mitra.perpustakaan.update', $revision), validPerpustakaanPayload($bandung, [
            'npp' => $revision->npp,
            'nama' => 'Perpustakaan Hasil Revisi',
            'submit_action' => StatusVerifikasi::Pending->value,
            'dokumen_sk' => UploadedFile::fake()->create('new-sk.pdf', 150, 'application/pdf'),
        ]))
        ->assertRedirect(route('mitra.perpustakaan.show', $revision));

    $revision->refresh();
    expect($revision->nama)->toBe('Perpustakaan Hasil Revisi');
    expect($revision->status)->toBe(StatusVerifikasi::Pending);
    expect($revision->catatan_verifikasi)->toBeNull();
    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($revision->dokumen_sk_path);
    expect(VerifikasiLog::where('perpustakaan_id', $revision->id)->count())->toBe(1);

    $pending = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);
    $verified = Perpustakaan::factory()->verified()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);

    $this->actingAs($mitra)->get(route('mitra.perpustakaan.edit', $pending))->assertForbidden();
    $this->actingAs($mitra)->put(route('mitra.perpustakaan.update', $verified), validPerpustakaanPayload($bandung, ['npp' => $verified->npp]))->assertForbidden();
});

test('mitra can soft delete only own draft and non mitra roles are forbidden', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $bandung = Kabupaten::where('kode', '3273')->firstOrFail();
    $admin = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $draft = Perpustakaan::factory()->draft()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);
    $pending = Perpustakaan::factory()->pending()->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $bandung->id,
    ]);

    $this->actingAs($mitra)->delete(route('mitra.perpustakaan.destroy', $pending))->assertForbidden();
    $this->actingAs($mitra)->delete(route('mitra.perpustakaan.destroy', $draft))->assertRedirect(route('mitra.perpustakaan.index'));
    expect(Perpustakaan::find($draft->id))->toBeNull();
    expect(Perpustakaan::withTrashed()->find($draft->id))->not->toBeNull();

    $this->flushSession();
    $this->actingAs($admin)->get(route('mitra.perpustakaan.index'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin)->get(route('mitra.perpustakaan.index'))->assertForbidden();
});
