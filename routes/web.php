<?php

use App\Enums\StatusVerifikasi;
use App\Http\Controllers\AdminKabupaten\DashboardController as AdminDashboardController;
use App\Http\Controllers\AdminKabupaten\VerifikasiController as AdminVerifikasiController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\PerpustakaanController as MitraPerpustakaanController;
use App\Http\Controllers\Superadmin\AdminKabupatenController as SuperadminAdminKabupatenController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\MasterWilayahController as SuperadminMasterWilayahController;
use App\Http\Controllers\Superadmin\PerpustakaanController as SuperadminPerpustakaanController;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\Provinsi;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    $publicStats = [
        'total_perpustakaan' => 0,
        'terverifikasi' => 0,
        'provinsi' => 0,
        'kabupaten' => 0,
    ];

    try {
        if (Schema::hasTable('perpustakaans')) {
            $publicStats = Cache::remember('stats:public', now()->addMinutes(10), fn (): array => [
                'total_perpustakaan' => Perpustakaan::query()->count(),
                'terverifikasi' => Perpustakaan::query()->withStatus(StatusVerifikasi::Verified)->count(),
                'provinsi' => Provinsi::query()->count(),
                'kabupaten' => Kabupaten::query()->count(),
            ]);
        }
    } catch (Throwable) {
        // Fallback stats when database is unavailable or not yet migrated.
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'publicStats' => $publicStats,
    ]);
});

Route::middleware('guest')->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::prefix('superadmin')->name('superadmin.')->middleware(['role:superadmin'])->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/refresh-cache', [SuperadminDashboardController::class, 'refreshCache'])->name('dashboard.refresh-cache');

        Route::get('/perpustakaan', [SuperadminPerpustakaanController::class, 'index'])->name('perpustakaan.index');
        Route::get('/perpustakaan/export', [SuperadminPerpustakaanController::class, 'export'])->name('perpustakaan.export');
        Route::get('/perpustakaan/{perpustakaan}', [SuperadminPerpustakaanController::class, 'show'])->name('perpustakaan.show');
        Route::post('/perpustakaan/{perpustakaan}/override', [SuperadminPerpustakaanController::class, 'override'])->name('perpustakaan.override');
        Route::delete('/perpustakaan/{perpustakaan}', [SuperadminPerpustakaanController::class, 'destroy'])->name('perpustakaan.destroy');
        Route::get('/perpustakaan/{perpustakaan}/dokumen', [SuperadminPerpustakaanController::class, 'dokumen'])->name('perpustakaan.dokumen');

        Route::get('/admin-kabupaten', [SuperadminAdminKabupatenController::class, 'index'])->name('admin-kabupaten.index');
        Route::post('/admin-kabupaten', [SuperadminAdminKabupatenController::class, 'store'])->name('admin-kabupaten.store');
        Route::put('/admin-kabupaten/{adminKabupaten}', [SuperadminAdminKabupatenController::class, 'update'])->name('admin-kabupaten.update');
        Route::delete('/admin-kabupaten/{adminKabupaten}', [SuperadminAdminKabupatenController::class, 'destroy'])->name('admin-kabupaten.destroy');

        Route::get('/wilayah', [SuperadminMasterWilayahController::class, 'index'])->name('wilayah.index');
        Route::post('/wilayah/provinsi', [SuperadminMasterWilayahController::class, 'storeProvinsi'])->name('wilayah.provinsi.store');
        Route::put('/wilayah/provinsi/{provinsi}', [SuperadminMasterWilayahController::class, 'updateProvinsi'])->name('wilayah.provinsi.update');
        Route::delete('/wilayah/provinsi/{provinsi}', [SuperadminMasterWilayahController::class, 'destroyProvinsi'])->name('wilayah.provinsi.destroy');
        Route::post('/wilayah/kabupaten', [SuperadminMasterWilayahController::class, 'storeKabupaten'])->name('wilayah.kabupaten.store');
        Route::put('/wilayah/kabupaten/{kabupaten}', [SuperadminMasterWilayahController::class, 'updateKabupaten'])->name('wilayah.kabupaten.update');
        Route::delete('/wilayah/kabupaten/{kabupaten}', [SuperadminMasterWilayahController::class, 'destroyKabupaten'])->name('wilayah.kabupaten.destroy');
    });

    Route::prefix('admin')->name('admin.')->middleware(['role:admin_kabupaten', 'kabupaten.scope'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/verifikasi', [AdminVerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::get('/verifikasi/{perpustakaan}', [AdminVerifikasiController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi/{perpustakaan}', [AdminVerifikasiController::class, 'decide'])->name('verifikasi.decide');
        Route::get('/verifikasi/{perpustakaan}/dokumen', [AdminVerifikasiController::class, 'dokumen'])->name('verifikasi.dokumen');
    });

    Route::prefix('mitra')->name('mitra.')->middleware(['role:mitra'])->group(function () {
        Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::resource('perpustakaan', MitraPerpustakaanController::class);
        Route::get('perpustakaan/{perpustakaan}/dokumen', [MitraPerpustakaanController::class, 'dokumen'])->name('perpustakaan.dokumen');
    });
});
