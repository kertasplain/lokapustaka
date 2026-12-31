<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\MitraActivationController;
use App\Http\Controllers\BidangPerpustakaan\DashboardController as BidangDashboardController;
use App\Http\Controllers\BidangPerpustakaan\KlaimPerpustakaanController as BidangKlaimController;
use App\Http\Controllers\BidangPerpustakaan\VerifikasiController as BidangVerifikasiController;
use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\DataNppController;
use App\Http\Controllers\InvalidWhatsappMemberController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\KlaimPerpustakaanController as MitraKlaimController;
use App\Http\Controllers\Mitra\KunjunganBulananController as MitraKunjunganBulananController;
use App\Http\Controllers\Mitra\PerpustakaanController as MitraPerpustakaanController;
use App\Http\Controllers\PublicPerpustakaanSearchController;
use App\Http\Controllers\Pustakawan\DashboardController as PustakawanDashboardController;
use App\Http\Controllers\StatistikController;
use App\Http\Controllers\Superadmin\AdminBidangController as SuperadminAdminBidangController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\GoogleAuthSettingController as SuperadminGoogleAuthSettingController;
use App\Http\Controllers\Superadmin\GowaSettingController as SuperadminGowaSettingController;
use App\Http\Controllers\Superadmin\HcaptchaSettingController as SuperadminHcaptchaSettingController;
use App\Http\Controllers\Superadmin\InlisliteReminderController as SuperadminInlisliteReminderController;
use App\Http\Controllers\Superadmin\KlaimPerpustakaanController as SuperadminKlaimController;
use App\Http\Controllers\Superadmin\MasterJenisPerpustakaanController as SuperadminMasterJenisController;
use App\Http\Controllers\Superadmin\MasterWilayahController as SuperadminMasterWilayahController;
use App\Http\Controllers\Superadmin\PerpusnasSyncController as SuperadminPerpusnasSyncController;
use App\Http\Controllers\Superadmin\PerpustakaanController as SuperadminPerpustakaanController;
use App\Http\Controllers\Superadmin\RoleController as SuperadminRoleController;
use App\Http\Controllers\Superadmin\SecurityNotificationSettingController as SuperadminSecurityNotificationSettingController;
use App\Http\Controllers\Superadmin\SiteSettingController as SuperadminSiteSettingController;
use App\Http\Controllers\Superadmin\UserController as SuperadminUserController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('welcome');
Route::get('/statistik', [StatistikController::class, 'index'])->name('statistik.index');
Route::get('/statistik/kecamatan-perpustakaan', [StatistikController::class, 'kecamatanLibraries'])
    ->middleware('throttle:60,1')
    ->name('statistik.kecamatan-perpustakaan');
Route::get('/data-npp', DataNppController::class)->name('data-npp.index');
Route::get('/kalender-event', [CalendarEventController::class, 'publicIndex'])->name('kalender-event.index');
Route::get('/register/perpustakaan-search', PublicPerpustakaanSearchController::class)
    ->middleware('throttle:60,1')
    ->name('register.perpustakaan.search');

Route::middleware(['guest', 'throttle:20,1'])->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

Route::prefix('aktivasi-akun')->name('mitra.activation.')->group(function () {
    Route::get('/{id}/{hash}', [MitraActivationController::class, 'show'])
        ->middleware('throttle:10,1')
        ->name('show');
    Route::post('/{id}/{hash}', [MitraActivationController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('verify');
    Route::post('/kirim-ulang', [MitraActivationController::class, 'resend'])
        ->middleware(['auth', 'throttle:6,1'])
        ->name('resend');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::prefix('pustakawan')->name('pustakawan.')->middleware(['not_superadmin', 'role_or_permission:pustakawan|event.manage'])->group(function () {
        Route::get('/dashboard', [PustakawanDashboardController::class, 'index'])->name('dashboard');
    });

    Route::prefix('kelola-event')->name('events.')->middleware(['role_or_permission:superadmin|pustakawan|event.manage'])->group(function () {
        Route::get('/', [CalendarEventController::class, 'index'])->name('index');
        Route::post('/', [CalendarEventController::class, 'store'])->name('store');
        Route::post('/notify-upcoming', [CalendarEventController::class, 'notifyUpcoming'])
            ->middleware('throttle:20,1')
            ->name('notify-upcoming');
        Route::put('/{event}', [CalendarEventController::class, 'update'])->name('update');
        Route::delete('/{event}', [CalendarEventController::class, 'destroy'])->name('destroy');
        Route::post('/{event}/notify', [CalendarEventController::class, 'notify'])
            ->middleware('throttle:20,1')
            ->name('notify');
    });

    Route::prefix('pemustaka-wa-tidak-valid')
        ->name('invalid-whatsapp.')
        ->middleware(['role:superadmin|admin_bidang_perpustakaan'])
        ->group(function () {
            Route::get('/', [InvalidWhatsappMemberController::class, 'index'])->name('index');
            Route::get('/export', [InvalidWhatsappMemberController::class, 'export'])
                ->middleware('throttle:20,1')
                ->name('export');
            Route::put('/template', [InvalidWhatsappMemberController::class, 'updateTemplate'])->name('template.update');
            Route::post('/notify-admin', [InvalidWhatsappMemberController::class, 'notifyAdmin'])
                ->middleware('throttle:20,1')
                ->name('notify-admin');
            Route::post('/{member}/notify', [InvalidWhatsappMemberController::class, 'notifySingle'])
                ->middleware('throttle:20,1')
                ->name('notify');
            Route::patch('/{member}/resolve', [InvalidWhatsappMemberController::class, 'resolve'])->name('resolve');
            Route::patch('/{member}/reopen', [InvalidWhatsappMemberController::class, 'reopen'])->name('reopen');
        });

    Route::prefix('superadmin')->name('superadmin.')->middleware(['role:superadmin'])->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/refresh-cache', [SuperadminDashboardController::class, 'refreshCache'])->name('dashboard.refresh-cache');

        Route::get('/perpustakaan', [SuperadminPerpustakaanController::class, 'index'])->name('perpustakaan.index');
        Route::get('/perpustakaan/create', [SuperadminPerpustakaanController::class, 'create'])->name('perpustakaan.create');
        Route::post('/perpustakaan', [SuperadminPerpustakaanController::class, 'store'])->name('perpustakaan.store');
        Route::get('/perpustakaan/export', [SuperadminPerpustakaanController::class, 'export'])
            ->middleware('throttle:20,1')
            ->name('perpustakaan.export');
        Route::get('/perpustakaan/{perpustakaan}', [SuperadminPerpustakaanController::class, 'show'])->name('perpustakaan.show');
        Route::get('/perpustakaan/{perpustakaan}/edit', [SuperadminPerpustakaanController::class, 'edit'])->name('perpustakaan.edit');
        Route::put('/perpustakaan/{perpustakaan}', [SuperadminPerpustakaanController::class, 'update'])->name('perpustakaan.update');
        Route::patch('/perpustakaan/{perpustakaan}/badges', [SuperadminPerpustakaanController::class, 'updateBadges'])->name('perpustakaan.badges');
        Route::post('/perpustakaan/{perpustakaan}/kunjungan', [SuperadminPerpustakaanController::class, 'storeKunjungan'])->name('perpustakaan.kunjungan.store');
        Route::delete('/perpustakaan/{perpustakaan}/kunjungan/{kunjungan}', [SuperadminPerpustakaanController::class, 'destroyKunjungan'])->name('perpustakaan.kunjungan.destroy');
        Route::post('/perpustakaan/{perpustakaan}/override', [SuperadminPerpustakaanController::class, 'override'])->name('perpustakaan.override');
        Route::delete('/perpustakaan/{perpustakaan}', [SuperadminPerpustakaanController::class, 'destroy'])->name('perpustakaan.destroy');
        Route::get('/perpustakaan/{perpustakaan}/dokumen', [SuperadminPerpustakaanController::class, 'dokumen'])->name('perpustakaan.dokumen');

        Route::get('/klaim-akun', [SuperadminKlaimController::class, 'index'])->name('klaim.index');
        Route::post('/klaim-akun/{claim}/approve', [SuperadminKlaimController::class, 'approve'])->name('klaim.approve');
        Route::post('/klaim-akun/{claim}/reject', [SuperadminKlaimController::class, 'reject'])->name('klaim.reject');

        Route::get('/sinkronisasi-perpusnas', [SuperadminPerpusnasSyncController::class, 'index'])->name('perpusnas-sync.index');
        Route::post('/sinkronisasi-perpusnas/import', [SuperadminPerpusnasSyncController::class, 'importFile'])
            ->middleware('throttle:15,1')
            ->name('perpusnas-sync.import');
        Route::post('/sinkronisasi-perpusnas/endpoint', [SuperadminPerpusnasSyncController::class, 'syncEndpoint'])
            ->middleware('throttle:15,1')
            ->name('perpusnas-sync.endpoint');
        Route::get('/sinkronisasi-perpusnas/template', [SuperadminPerpusnasSyncController::class, 'downloadTemplate'])->name('perpusnas-sync.template');

        Route::get('/admin-bidang', [SuperadminAdminBidangController::class, 'index'])->name('admin-bidang.index');
        Route::post('/admin-bidang', [SuperadminAdminBidangController::class, 'store'])->name('admin-bidang.store');
        Route::put('/admin-bidang/{adminBidang}', [SuperadminAdminBidangController::class, 'update'])->name('admin-bidang.update');
        Route::delete('/admin-bidang/{adminBidang}', [SuperadminAdminBidangController::class, 'destroy'])->name('admin-bidang.destroy');

        Route::get('/roles', [SuperadminRoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [SuperadminRoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [SuperadminRoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [SuperadminRoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/users', [SuperadminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [SuperadminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [SuperadminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [SuperadminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('/settings', [SuperadminSiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SuperadminSiteSettingController::class, 'update'])->name('settings.update');

        Route::get('/gowa', [SuperadminGowaSettingController::class, 'edit'])->name('gowa.edit');
        Route::put('/gowa', [SuperadminGowaSettingController::class, 'update'])->name('gowa.update');
        Route::get('/gowa/status', [SuperadminGowaSettingController::class, 'status'])->name('gowa.status');
        Route::post('/gowa/check-status', [SuperadminGowaSettingController::class, 'checkStatus'])
            ->middleware('throttle:20,1')
            ->name('gowa.check-status');
        Route::post('/gowa/test', [SuperadminGowaSettingController::class, 'test'])
            ->middleware('throttle:20,1')
            ->name('gowa.test');
        Route::post('/gowa/activation-logs/{user}/resend', [SuperadminGowaSettingController::class, 'resendActivation'])
            ->middleware('throttle:20,1')
            ->name('gowa.activation-resend');

        Route::get('/inlislite', [SuperadminInlisliteReminderController::class, 'edit'])->name('inlislite.edit');
        Route::put('/inlislite', [SuperadminInlisliteReminderController::class, 'update'])->name('inlislite.update');
        Route::post('/inlislite/test-connection', [SuperadminInlisliteReminderController::class, 'testConnection'])
            ->middleware('throttle:20,1')
            ->name('inlislite.test-connection');
        Route::post('/inlislite/preview', [SuperadminInlisliteReminderController::class, 'preview'])
            ->middleware('throttle:20,1')
            ->name('inlislite.preview');
        Route::post('/inlislite/send', [SuperadminInlisliteReminderController::class, 'send'])
            ->middleware('throttle:20,1')
            ->name('inlislite.send');
        Route::post('/inlislite/circulation/preview', [SuperadminInlisliteReminderController::class, 'previewCirculation'])
            ->middleware('throttle:20,1')
            ->name('inlislite.circulation.preview');
        Route::post('/inlislite/circulation/send', [SuperadminInlisliteReminderController::class, 'sendCirculation'])
            ->middleware('throttle:20,1')
            ->name('inlislite.circulation.send');
        Route::post('/inlislite/sync-data', [SuperadminInlisliteReminderController::class, 'syncData'])
            ->middleware('throttle:20,1')
            ->name('inlislite.sync-data');
        Route::post('/inlislite/send-daily-report', [SuperadminInlisliteReminderController::class, 'sendDailyReport'])
            ->middleware('throttle:20,1')
            ->name('inlislite.send-daily-report');

        Route::get('/google-auth', [SuperadminGoogleAuthSettingController::class, 'edit'])->name('google-auth.edit');
        Route::put('/google-auth', [SuperadminGoogleAuthSettingController::class, 'update'])->name('google-auth.update');

        Route::get('/hcaptcha', [SuperadminHcaptchaSettingController::class, 'edit'])->name('hcaptcha.edit');
        Route::put('/hcaptcha', [SuperadminHcaptchaSettingController::class, 'update'])->name('hcaptcha.update');

        Route::get('/security-notifications', [SuperadminSecurityNotificationSettingController::class, 'edit'])->name('security-notifications.edit');
        Route::put('/security-notifications', [SuperadminSecurityNotificationSettingController::class, 'update'])->name('security-notifications.update');
        Route::post('/security-notifications/test', [SuperadminSecurityNotificationSettingController::class, 'test'])
            ->middleware('throttle:20,1')
            ->name('security-notifications.test');

        Route::get('/jenis-perpustakaan', [SuperadminMasterJenisController::class, 'index'])->name('jenis-perpustakaan.index');
        Route::post('/jenis-perpustakaan', [SuperadminMasterJenisController::class, 'store'])->name('jenis-perpustakaan.store');
        Route::put('/jenis-perpustakaan/{jenisPerpustakaan}', [SuperadminMasterJenisController::class, 'update'])->name('jenis-perpustakaan.update');
        Route::delete('/jenis-perpustakaan/{jenisPerpustakaan}', [SuperadminMasterJenisController::class, 'destroy'])->name('jenis-perpustakaan.destroy');

        Route::get('/wilayah', [SuperadminMasterWilayahController::class, 'index'])->name('wilayah.index');
        Route::post('/wilayah/kecamatan', [SuperadminMasterWilayahController::class, 'storeKecamatan'])->name('wilayah.kecamatan.store');
        Route::put('/wilayah/kecamatan/{kecamatan}', [SuperadminMasterWilayahController::class, 'updateKecamatan'])->name('wilayah.kecamatan.update');
        Route::delete('/wilayah/kecamatan/{kecamatan}', [SuperadminMasterWilayahController::class, 'destroyKecamatan'])->name('wilayah.kecamatan.destroy');
        Route::post('/wilayah/desa', [SuperadminMasterWilayahController::class, 'storeDesa'])->name('wilayah.desa.store');
        Route::put('/wilayah/desa/{desa}', [SuperadminMasterWilayahController::class, 'updateDesa'])->name('wilayah.desa.update');
        Route::delete('/wilayah/desa/{desa}', [SuperadminMasterWilayahController::class, 'destroyDesa'])->name('wilayah.desa.destroy');
    });

    Route::prefix('bidang')->name('bidang.')->middleware(['not_superadmin', 'role_or_permission:admin_bidang_perpustakaan|perpustakaan.verify|perpustakaan.badge'])->group(function () {
        Route::get('/dashboard', [BidangDashboardController::class, 'index'])->name('dashboard');
        Route::get('/verifikasi', [BidangVerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::get('/verifikasi/{perpustakaan}', [BidangVerifikasiController::class, 'show'])->name('verifikasi.show');
        Route::post('/verifikasi/{perpustakaan}', [BidangVerifikasiController::class, 'decide'])->name('verifikasi.decide');
        Route::patch('/verifikasi/{perpustakaan}/badges', [BidangVerifikasiController::class, 'updateBadges'])->name('verifikasi.badges');
        Route::get('/verifikasi/{perpustakaan}/dokumen', [BidangVerifikasiController::class, 'dokumen'])->name('verifikasi.dokumen');

        Route::get('/klaim-akun', [BidangKlaimController::class, 'index'])->name('klaim.index');
        Route::post('/klaim-akun/{claim}/approve', [BidangKlaimController::class, 'approve'])->name('klaim.approve');
        Route::post('/klaim-akun/{claim}/reject', [BidangKlaimController::class, 'reject'])->name('klaim.reject');
    });

    Route::prefix('mitra')->name('mitra.')->middleware(['not_superadmin', 'role_or_permission:mitra|perpustakaan.create'])->group(function () {
        Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');
        Route::post('/klaim-perpustakaan', [MitraKlaimController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('klaim.store');
        Route::resource('perpustakaan', MitraPerpustakaanController::class);
        Route::get('perpustakaan/{perpustakaan}/dokumen', [MitraPerpustakaanController::class, 'dokumen'])->name('perpustakaan.dokumen');
        Route::post('perpustakaan/{perpustakaan}/kunjungan', [MitraKunjunganBulananController::class, 'store'])->name('perpustakaan.kunjungan.store');
        Route::delete('perpustakaan/{perpustakaan}/kunjungan/{kunjungan}', [MitraKunjunganBulananController::class, 'destroy'])->name('perpustakaan.kunjungan.destroy');
    });
});
