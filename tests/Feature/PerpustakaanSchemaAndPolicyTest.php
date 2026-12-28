<?php

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;

test('perpustakaan and verifikasi log models cast enums keep relations and enforce unique npp', function () {
    $mitra = User::factory()->mitra()->create();
    $admin = User::factory()->adminKabupaten()->create();

    $perpustakaan = Perpustakaan::factory()->verified($admin)->create([
        'user_id' => $mitra->id,
        'kabupaten_id' => $admin->kabupaten_id,
        'npp' => '3273011234567890',
        'jenis_perpustakaan' => JenisPerpustakaan::Umum,
        'status_akreditasi' => StatusAkreditasi::A,
    ]);

    $log = VerifikasiLog::factory()->create([
        'perpustakaan_id' => $perpustakaan->id,
        'verifikator_id' => $admin->id,
        'status_sebelumnya' => StatusVerifikasi::Pending,
        'status_sesudahnya' => StatusVerifikasi::Verified,
        'catatan' => 'Terverifikasi lengkap.',
    ]);

    expect($perpustakaan->fresh()->jenis_perpustakaan)->toBe(JenisPerpustakaan::Umum);
    expect($perpustakaan->fresh()->status_akreditasi)->toBe(StatusAkreditasi::A);
    expect($perpustakaan->fresh()->status)->toBe(StatusVerifikasi::Verified);
    expect($perpustakaan->user->is($mitra))->toBeTrue();
    expect($perpustakaan->kabupaten->is($admin->kabupaten))->toBeTrue();
    expect($perpustakaan->provinsi->is($admin->kabupaten->provinsi))->toBeTrue();
    expect($perpustakaan->verifikator->is($admin))->toBeTrue();
    expect($perpustakaan->verifikasiLogs)->toHaveCount(1);

    expect($log->fresh()->status_sebelumnya)->toBe(StatusVerifikasi::Pending);
    expect($log->fresh()->status_sesudahnya)->toBe(StatusVerifikasi::Verified);
    expect($log->perpustakaan->is($perpustakaan))->toBeTrue();
    expect($log->verifikator->is($admin))->toBeTrue();

    expect($mitra->perpustakaans)->toHaveCount(1);
    expect($admin->verifikasiLogs)->toHaveCount(1);
    expect($admin->kabupaten->perpustakaans)->toHaveCount(1);
    expect($admin->kabupaten->provinsi->perpustakaans)->toHaveCount(1);

    expect(fn () => Perpustakaan::factory()->create(['npp' => '3273011234567890']))
        ->toThrow(QueryException::class);

    $perpustakaan->delete();

    expect(Perpustakaan::count())->toBe(0);
    expect(Perpustakaan::withTrashed()->count())->toBe(1);
});

test('perpustakaan query scopes isolate records by role and status', function () {
    $kabA = Kabupaten::factory()->create();
    $kabB = Kabupaten::factory()->create();

    $superadmin = User::factory()->superadmin()->create();
    $adminA = User::factory()->adminKabupaten($kabA)->create();
    $adminNoKab = User::factory()->adminKabupaten()->create(['kabupaten_id' => null]);
    $mitra1 = User::factory()->mitra()->create();
    $mitra2 = User::factory()->mitra()->create();

    $p1 = Perpustakaan::factory()->pending()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabA->id]);
    $p2 = Perpustakaan::factory()->draft()->create(['user_id' => $mitra2->id, 'kabupaten_id' => $kabA->id]);
    $p3 = Perpustakaan::factory()->verified()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabB->id]);

    expect(Perpustakaan::forUser($superadmin)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p2->id, $p3->id]);
    expect(Perpustakaan::forUser($adminA)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p2->id]);
    expect(Perpustakaan::forUser($adminNoKab)->count())->toBe(0);
    expect(Perpustakaan::forUser($mitra1)->pluck('id')->all())->toEqualCanonicalizing([$p1->id, $p3->id]);
    expect(Perpustakaan::withStatus(StatusVerifikasi::Pending)->pluck('id')->all())->toBe([$p1->id]);
});

test('perpustakaan policy enforces rbac and kabupaten scoping rules', function () {
    $kabA = Kabupaten::factory()->create();
    $kabB = Kabupaten::factory()->create();

    $superadmin = User::factory()->superadmin()->create();
    $adminA = User::factory()->adminKabupaten($kabA)->create();
    $mitra1 = User::factory()->mitra()->create();
    $mitra2 = User::factory()->mitra()->create();

    $draftOwn = Perpustakaan::factory()->draft()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabA->id]);
    $revisionOwn = Perpustakaan::factory()->revision()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabA->id]);
    $pendingOwn = Perpustakaan::factory()->pending()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabA->id]);
    $verifiedOwn = Perpustakaan::factory()->verified()->create(['user_id' => $mitra1->id, 'kabupaten_id' => $kabA->id]);
    $otherKab = Perpustakaan::factory()->pending()->create(['user_id' => $mitra2->id, 'kabupaten_id' => $kabB->id]);

    // Mitra
    expect(Gate::forUser($mitra1)->allows('create', Perpustakaan::class))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('view', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $revisionOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('update', $pendingOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('update', $verifiedOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('delete', $draftOwn))->toBeTrue();
    expect(Gate::forUser($mitra1)->allows('delete', $revisionOwn))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('view', $otherKab))->toBeFalse();
    expect(Gate::forUser($mitra1)->allows('verify', $pendingOwn))->toBeFalse();

    // Admin Kabupaten
    expect(Gate::forUser($adminA)->allows('create', Perpustakaan::class))->toBeFalse();
    expect(Gate::forUser($adminA)->allows('view', $pendingOwn))->toBeTrue();
    expect(Gate::forUser($adminA)->allows('verify', $pendingOwn))->toBeTrue();
    expect(Gate::forUser($adminA)->allows('update', $pendingOwn))->toBeFalse();
    expect(Gate::forUser($adminA)->allows('delete', $draftOwn))->toBeFalse();
    expect(Gate::forUser($adminA)->allows('view', $otherKab))->toBeFalse();
    expect(Gate::forUser($adminA)->allows('verify', $otherKab))->toBeFalse();

    // Superadmin
    expect(Gate::forUser($superadmin)->allows('create', Perpustakaan::class))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('view', $otherKab))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('update', $verifiedOwn))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('delete', $verifiedOwn))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('verify', $otherKab))->toBeTrue();
});
