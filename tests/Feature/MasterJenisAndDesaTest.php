<?php

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MasterJenisPerpustakaan;
use App\Models\Perpustakaan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('superadmin can manage custom master jenis perpustakaan and use it on libraries', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $coreUmum = MasterJenisPerpustakaan::where('kode', 'umum')->firstOrFail();

    // Protect core jenis from deletion and code change
    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.jenis-perpustakaan.destroy', $coreUmum))
        ->assertSessionHas('error');

    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.jenis-perpustakaan.update', $coreUmum), [
            'kode' => 'umum_ubah',
            'nama' => 'Perpustakaan Umum',
        ])
        ->assertSessionHas('error');

    // Create custom jenis
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.jenis-perpustakaan.store'), [
            'kode' => 'tbm_desa',
            'nama' => 'Taman Baca Masyarakat Desa',
            'deskripsi' => 'TBM yang dikelola masyarakat desa.',
            'urutan' => 5,
            'is_active' => true,
        ])
        ->assertRedirect(route('superadmin.jenis-perpustakaan.index'));

    $tbm = MasterJenisPerpustakaan::where('kode', 'tbm_desa')->firstOrFail();

    // Store library using custom jenis code
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.perpustakaan.store'), [
            'user_id' => $mitra->id,
            'npp' => '3308087777770001',
            'nama' => 'TBM Sinar Merapi',
            'jenis_perpustakaan' => 'tbm_desa',
            'alamat' => 'Jl. Raya Sawitan No. 9',
            'kecamatan' => 'Mungkid',
            'desa' => 'Sawitan',
            'jumlah_pustakawan' => 1,
            'jumlah_tenaga_teknis' => 1,
            'jumlah_judul_buku' => 450,
            'jumlah_eksemplar_buku' => 800,
            'jumlah_koleksi_digital' => 50,
            'jumlah_anggota' => 95,
            'jumlah_pengunjung_bulanan' => 120,
            'status_akreditasi' => StatusAkreditasi::Belum->value,
            'status' => StatusVerifikasi::Verified->value,
        ])
        ->assertRedirect();

    $perpus = Perpustakaan::where('npp', '3308087777770001')->firstOrFail();
    expect($perpus->jenisCode())->toBe('tbm_desa');
    expect($perpus->jenisLabel())->toBe('TAMAN BACA MASYARAKAT DESA');

    // Public portal renders custom jenis cleanly
    $this->get('/?jenis=tbm_desa')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directory.total', 1)
            ->where('directory.data.0.jenis_label', 'TAMAN BACA MASYARAKAT DESA')
        );

    // Cannot delete jenis while used
    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.jenis-perpustakaan.destroy', $tbm))
        ->assertSessionHas('error');

    // Cleanup library then delete custom jenis succeeds
    $perpus->forceDelete();
    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.jenis-perpustakaan.destroy', $tbm))
        ->assertRedirect(route('superadmin.jenis-perpustakaan.index'));

    expect(MasterJenisPerpustakaan::find($tbm->id))->toBeNull();
});

test('superadmin can manage master desa grouped per kecamatan and non superadmin is forbidden', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $mungkid = Kecamatan::where('kode', '330808')->firstOrFail();

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.wilayah.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Wilayah/Index')
            ->where('summary.total_kecamatan', 21)
            ->where('summary.total_desa', 367)
            ->where('summary.total_kelurahan', 5)
            ->has('groupedDesas', 21)
        );

    // Create new desa under Mungkid
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.wilayah.desa.store'), [
            'kecamatan_id' => $mungkid->id,
            'kode' => '3308082099',
            'nama' => 'Desa Uji Magelang',
            'tipe' => 'desa',
        ])
        ->assertRedirect();

    $desa = Desa::where('kode', '3308082099')->firstOrFail();
    $perpus = Perpustakaan::factory()->create([
        'kecamatan' => 'MUNGKID',
        'desa' => 'DESA UJI MAGELANG',
    ]);

    // Update desa cascades name to perpustakaans
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.wilayah.desa.update', $desa), [
            'kecamatan_id' => $mungkid->id,
            'kode' => '3308082099',
            'nama' => 'Desa Uji Baru',
            'tipe' => 'kelurahan',
        ])
        ->assertRedirect();

    expect($perpus->fresh()->desa)->toBe('DESA UJI BARU');
    expect($desa->fresh()->tipe)->toBe('kelurahan');

    // Protect referenced desa & kecamatan with desas
    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.wilayah.desa.destroy', $desa))
        ->assertSessionHas('error');

    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.wilayah.kecamatan.destroy', $mungkid))
        ->assertSessionHas('error');

    // Delete unreferenced desa succeeds
    $perpus->forceDelete();
    $this->actingAs($superadmin, 'sanctum')
        ->delete(route('superadmin.wilayah.desa.destroy', $desa))
        ->assertRedirect();

    expect(Desa::find($desa->id))->toBeNull();

    // Non superadmin forbidden
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.jenis-perpustakaan.index'))->assertForbidden();
    $this->actingAs($mitra, 'sanctum')->post(route('superadmin.wilayah.desa.store'), [])->assertForbidden();
});
