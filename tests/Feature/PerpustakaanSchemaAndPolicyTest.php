<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use Database\Seeders\WilayahSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;

test('perpustakaan and verifikasi log models cast enums keep relations and enforce unique npp', function () {
    $this->seed(WilayahSeeder::class);

    $mitra = User::factory()->mitra()->create();
    $adminBidang = User::factory()->adminBidangPerpustakaan()->create();

    $perpustakaan = Perpustakaan::factory()->verified($adminBidang)->create([
        'user_id' => $mitra->id,
        'npp' => '3308081234567890',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum,
        'status_akreditasi' => StatusAkreditasi::A,
    ]);

    $log = VerifikasiLog::factory()->create([
        'perpustakaan_id' => $perpustakaan->id,
        'verifikator_id' => $adminBidang->id,
        'status_sebelumnya' => StatusVerifikasi::Pending,
        'status_sesudahnya' => StatusVerifikasi::Verified,
        'catatan' => 'Terverifikasi lengkap.',
    ]);

    expect($perpustakaan->fresh()->jenis_perpustakaan)->toBe(JenisPerpustakaan::Umum);
    expect($perpustakaan->fresh()->status_akreditasi)->toBe(StatusAkreditasi::A);
    expect($perpustakaan->fresh()->status)->toBe(StatusVerifikasi::Verified);
    expect($perpustakaan->user->is($mitra))->toBeTrue();
    expect($perpustakaan->kabupaten->kode)->toBe('3308');
    expect($perpustakaan->provinsi->kode)->toBe('33');
    expect($perpustakaan->verifikator->is($adminBidang))->toBeTrue();
    expect($perpustakaan->verifikasiLogs)->toHaveCount(1);

    expect($log->fresh()->status_sebelumnya)->toBe(StatusVerifikasi::Pending);
    expect($log->fresh()->status_sesudahnya)->toBe(StatusVerifikasi::Verified);
    expect($log->perpustakaan->is($perpustakaan))->toBeTrue();
    expect($log->verifikator->is($adminBidang))->toBeTrue();

    expect($mitra->perpustakaans)->toHaveCount(1);
    expect($adminBidang->verifikasiLogs)->toHaveCount(1);

    expect(fn () => Perpustakaan::factory()->create(['npp' => '3308081234567890']))
        ->toThrow(QueryException::class);

    $perpustakaan->delete();

    expect(Perpustakaan::count())->toBe(0);
    expect(Perpustakaan::withTrashed()->count())->toBe(1);
});

test('perpustakaan query scopes isolate records by role and status', function () {
    $this->seed(WilayahSeeder::class);

    $superadmin = User::factory()->superadmin()->create();
    $adminBidang = User::factory()->adminBidangPerpustakaan()->create();
    $mitra1 = User::factory()->mitra()->create();
    $mitra2 = User::factory()->mitra()->create();

    $p1 = Perpustakaan::factory()->pending()->create(['user_id' => $mitra1->id]);
    $p2 = Perpustakaan::factory()->draft()->create(['user_id' => $mitra2->id]);
    $p3 = Perpustakaan::factory()->verified()->create(['user_id' => $mitra1->id]);

    expect(Perpustakaan::forUser($superadmin)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p2->id, $p3->id]);
    expect(Perpustakaan::forUser($adminBidang)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p2->id, $p3->id]);
    expect(Perpustakaan::forUser($mitra1)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p3->id]);
    expect(Perpustakaan::withStatus(StatusVerifikasi::Pending)->pluck('id')->all())->toBe([$p1->id]);
});

test('perpustakaan policy enforces rbac for superadmin admin bidang and mitra', function () {
    $this->seed(WilayahSeeder::class);

    $superadmin = User::factory()->superadmin()->create();
    $adminBidang = User::factory()->adminBidangPerpustakaan()->create();
    $mitra1 = User::factory()->mitra()->create();
    $mitra2 = User::factory()->mitra()->create();

    $draftOwn = Perpustakaan::factory()->draft()->create(['user_id' => $mitra1->id]);
    $revisionOwn = Perpustakaan::factory()->revision()->create(['user_id' => $mitra1->id]);
    $pendingOwn = Perpustakaan::factory()->pending()->create(['user_id' => $mitra1->id]);
    $verifiedOwn = Perpustakaan::factory()->verified()->create(['user_id' => $mitra1->id]);
    $otherMitraRecord = Perpustakaan::factory()->pending()->create(['user_id' => $mitra2->id]);

    // Mitra
    expect(Gate::forUser($mitra1)->allows('create', Perpustakaan::class))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('view', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $revisionOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $pendingOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('update', $verifiedOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('delete', $verifiedOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('delete', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('delete', $revisionOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('view', $otherMitraRecord))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('verify', $pendingOwn))->toBeFalse();

    // Admin Bidang Perpustakaan
    expect(Gate::forUser($adminBidang)->allows('create', Perpustakaan::class))->toBeFalse();
    expect(Gate::forUser($adminBidang)->allows('view', $pendingOwn))->toBeTrue();
    expect(Gate::forUser($adminBidang)->allows('view', $otherMitraRecord))->toBeTrue();
    expect(Gate::forUser($adminBidang)->allows('verify', $pendingOwn))->toBeTrue();
    expect(Gate::forUser($adminBidang)->allows('verify', $otherMitraRecord))->toBeTrue();
    expect(Gate::forUser($adminBidang)->allows('update', $pendingOwn))->toBeFalse();
    expect(Gate::forUser($adminBidang)->allows('delete', $draftOwn))->toBeFalse();

    // Superadmin
    expect(Gate::forUser($superadmin)->allows('create', Perpustakaan::class))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('view', $otherMitraRecord))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('update', $verifiedOwn))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('delete', $verifiedOwn))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('verify', $otherMitraRecord))->toBeTrue();
});
