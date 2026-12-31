<?php

use App\Models\GowaNotificationLog;
use App\Models\Perpustakaan;
use App\Models\PerpustakaanClaimRequest;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;

function configureGowaEnabled(array $overrides = []): void
{
    app(GowaSettingService::class)->update(array_merge([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000/',
        'gowa_username' => 'admin_gowa',
        'gowa_password' => 'rahasia-gowa-123',
        'gowa_device_id' => 'device-sitemo-01',
        'gowa_admin_bidang_phones' => "081234567890\n120363021234567890@g.us",
        'gowa_timeout' => 8,
    ], $overrides));
}

test('only superadmin can access and save gowa settings and password is encrypted and never leaked', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.gowa.edit'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->put(route('superadmin.gowa.update'), ['gowa_enabled' => false])->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.gowa.edit'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.gowa.update'), [
            'gowa_enabled' => true,
            'gowa_base_url' => 'https://gowa.magelangkab.go.id/',
            'gowa_username' => 'sitemo_bot',
            'gowa_password' => 'SuperSecretPassword!',
            'gowa_device_id' => 'disp-magelang-1',
            'gowa_admin_bidang_phones' => "081234567890\n6281122334455",
            'gowa_timeout' => 12,
        ])
        ->assertRedirect(route('superadmin.gowa.edit'));

    // Password tersimpan terenkripsi, bukan plaintext
    $rawPassword = SiteSetting::where('key', 'gowa_password')->value('value');
    expect($rawPassword)->not->toBe('SuperSecretPassword!');
    expect(Crypt::decryptString($rawPassword))->toBe('SuperSecretPassword!');

    // Props halaman Superadmin tidak mengembalikan gowa_password plaintext
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Gowa/Index')
            ->where('gowa.gowa_enabled', true)
            ->where('gowa.gowa_base_url', 'https://gowa.magelangkab.go.id')
            ->where('gowa.has_password', true)
            ->missing('gowa.gowa_password')
        );

    // Kredensial GOWA tidak pernah bocor di halaman publik /
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('siteSettings.gowa_enabled')
            ->missing('siteSettings.gowa_base_url')
            ->missing('siteSettings.gowa_username')
            ->missing('siteSettings.gowa_password')
            ->missing('siteSettings.gowa_device_id')
            ->missing('siteSettings.gowa_admin_bidang_phones')
        );
});

test('superadmin can send test whatsapp notification via gowa with basic auth and device id header', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureGowaEnabled();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS', 'message' => 'Message sent'], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.test'), [
            'test_phone' => '0812-3456-7890',
            'test_message' => 'Tes koneksi GOWA SITEMO.',
        ])
        ->assertRedirect(route('superadmin.gowa.edit'))
        ->assertSessionHas('success');

    Http::assertSent(function (Request $request) {
        $expectedAuth = 'Basic '.base64_encode('admin_gowa:rahasia-gowa-123');

        return $request->url() === 'http://gowa.internal:3000/send/message'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', $expectedAuth)
            && $request->hasHeader('X-Device-Id', 'device-sitemo-01')
            && $request['phone'] === '6281234567890'
            && $request['message'] === 'Tes koneksi GOWA SITEMO.';
    });
});

test('manual registration linking library notifies all admin bidang recipients including group jid', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureGowaEnabled();
    Sleep::fake();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN SMAN 1 MUNGKID',
        'npp' => '3308011A0000001',
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
    ]);

    $this->post('/register', [
        'name' => 'Budi Pustakawan',
        'email' => 'budi@sman1mungkid.sch.id',
        'whatsapp_number' => '085612345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'hubungkan_perpustakaan' => true,
        'perpustakaan_id' => $perpus->id,
        'catatan_pemohon' => 'kepala perpustakaan',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    // 2 pesan ke Admin Bidang/grup + 1 pesan aktivasi ke pendaftar
    Http::assertSentCount(3);
    Sleep::assertSequence([
        Sleep::for(5)->seconds(),
    ]);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'BUDI PUSTAKAWAN')
        && str_contains($request['message'], 'budi@sman1mungkid.sch.id')
        && str_contains($request['message'], 'PERPUSTAKAAN SMAN 1 MUNGKID')
        && str_contains($request['message'], '3308011A0000001')
        && str_contains($request['message'], route('bidang.klaim.index')));

    Http::assertSent(fn (Request $request) => $request['phone'] === '120363021234567890@g.us'
        && str_contains($request['message'], 'PERPUSTAKAAN SMAN 1 MUNGKID'));

    Http::assertSent(fn (Request $request) => $request['phone'] === '6285612345678'
        && str_contains($request['message'], 'BUDI PUSTAKAWAN')
        && str_contains($request['message'], '/aktivasi-akun/'));
});

test('google registration linking library triggers gowa notification', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureGowaEnabled(['gowa_admin_bidang_phones' => '081234567890']);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN DESA SAWITAN',
        'kecamatan' => 'MUNGKID',
        'desa' => 'SAWITAN',
    ]);

    $googleUser = Mockery::mock(SocialiteUserContract::class);
    $googleUser->shouldReceive('getId')->andReturn('google-gowa-001');
    $googleUser->shouldReceive('getEmail')->andReturn('admin.desa@magelang.go.id');
    $googleUser->shouldReceive('getName')->andReturn('Siti Pengelola');
    $googleUser->shouldReceive('getNickname')->andReturn('Siti');

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));
    $provider->shouldReceive('user')->once()->andReturn($googleUser);

    Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

    $this->get(route('auth.google.redirect', [
        'perpustakaan_id' => $perpus->id,
        'catatan_pemohon' => 'pengelola perpusdes',
    ]))->assertRedirect('https://accounts.google.com/o/oauth2/auth');

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('mitra.dashboard'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'SITI PENGELOLA')
        && str_contains($request['message'], 'PERPUSTAKAAN DESA SAWITAN'));
});

test('mitra dashboard claim request triggers gowa notification', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureGowaEnabled(['gowa_admin_bidang_phones' => '081234567890']);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $mitra = User::factory()->mitra()->create(['email' => 'mitra.klaim@example.com']);
    $mitra->assignRole('mitra');
    $perpus = Perpustakaan::factory()->verified()->create([
        'nama' => 'PERPUSTAKAAN SDN 1 MUNTILAN',
        'kecamatan' => 'MUNTILAN',
        'desa' => 'MUNTILAN',
    ]);

    $this->actingAs($mitra, 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus->id,
            'catatan_pemohon' => 'operator sekolah',
        ])
        ->assertRedirect(route('mitra.dashboard'));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'PERPUSTAKAAN SDN 1 MUNTILAN'));
});

test('registration and claim still succeed when gowa returns error or is disabled', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureGowaEnabled(['gowa_admin_bidang_phones' => '081234567890']);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['message' => 'Internal error'], 500),
    ]);

    $perpus = Perpustakaan::factory()->verified()->create();

    $this->post('/register', [
        'name' => 'Pengelola Failsafe',
        'email' => 'failsafe@example.com',
        'whatsapp_number' => '081900001111',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'hubungkan_perpustakaan' => true,
        'perpustakaan_id' => $perpus->id,
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'failsafe@example.com')->firstOrFail();
    expect(PerpustakaanClaimRequest::where('user_id', $user->id)->exists())->toBeTrue();

    // Nonaktifkan GOWA dan pastikan tidak ada request HTTP baru
    app(GowaSettingService::class)->update([
        'gowa_enabled' => false,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081234567890',
    ]);

    $mitraDisabled = User::factory()->mitra()->create(['email' => 'failsafe.disabled@example.com']);
    $mitraDisabled->assignRole('mitra');
    $perpus2 = Perpustakaan::factory()->verified()->create();
    $this->flushSession();
    $this->actingAs($mitraDisabled, 'sanctum')
        ->post(route('mitra.klaim.store'), [
            'perpustakaan_id' => $perpus2->id,
        ])
        ->assertRedirect(route('mitra.dashboard'));

    // 1 notif klaim Admin Bidang + 1 notif aktivasi pendaftar
    Http::assertSentCount(2);
});

test('superadmin can check gowa connected whatsapp account status and legacy format and changing url resets status', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    // RBAC: non-superadmin ditolak
    $this->actingAs($adminBidang, 'sanctum')->post(route('superadmin.gowa.check-status'))->assertForbidden();
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->post(route('superadmin.gowa.check-status'))->assertForbidden();

    // Format GOWA modern: GET /devices/{device_id}/status
    configureGowaEnabled();
    Http::fake([
        'http://gowa.internal:3000/devices/device-sitemo-01/status' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'device_id' => 'device-sitemo-01',
                'name' => 'DISPUSPA Bot',
                'jid' => '6281234567890:14@s.whatsapp.net',
                'is_connected' => true,
                'is_logged_in' => true,
            ],
        ], 200),
    ]);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.check-status'))
        ->assertRedirect(route('superadmin.gowa.edit'))
        ->assertSessionHas('success');

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('gowa.account_connected', true)
            ->where('gowa.account_name', 'DISPUSPA Bot')
            ->where('gowa.account_phone', '6281234567890')
        );

    // Ubah URL server -> status terhubung di-reset
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.gowa.update'), [
            'gowa_enabled' => true,
            'gowa_base_url' => 'http://gowa-legacy.internal:3000',
            'gowa_device_id' => '',
            'gowa_admin_bidang_phones' => '081234567890',
        ])
        ->assertRedirect(route('superadmin.gowa.edit'));

    expect(app(GowaSettingService::class)->config()['account_connected'])->toBeFalse();

    // Format GOWA legacy: GET /app/devices
    Http::fake([
        'http://gowa-legacy.internal:3000/app/devices' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                [
                    'name' => 'Perpusda Magelang',
                    'device' => '6289988776655:2@s.whatsapp.net',
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.check-status'))
        ->assertRedirect(route('superadmin.gowa.edit'))
        ->assertSessionHas('success');

    $cfgLegacy = app(GowaSettingService::class)->config();
    expect($cfgLegacy['account_connected'])->toBeTrue();
    expect($cfgLegacy['account_name'])->toBe('Perpusda Magelang');
    expect($cfgLegacy['account_phone'])->toBe('6289988776655');

    // Akun belum terhubung / kosong
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.gowa.update'), [
            'gowa_enabled' => true,
            'gowa_base_url' => 'http://gowa-empty.internal:3000',
            'gowa_device_id' => '',
            'gowa_admin_bidang_phones' => '081234567890',
        ])
        ->assertRedirect(route('superadmin.gowa.edit'));

    Http::fake([
        'http://gowa-empty.internal:3000/*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [],
        ], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.check-status'))
        ->assertRedirect(route('superadmin.gowa.edit'))
        ->assertSessionHas('error');

    expect(app(GowaSettingService::class)->config()['account_connected'])->toBeFalse();
});

test('gowa json status endpoint detects single device phone across gowa v8 fallback formats', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    // RBAC
    $this->actingAs($adminBidang, 'sanctum')->getJson(route('superadmin.gowa.status'))->assertForbidden();
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->getJson(route('superadmin.gowa.status'))->assertForbidden();

    // 1. /app/devices mengembalikan 404 -> fallback ke /devices format GOWA v8
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa-v8.internal:3000',
        'gowa_device_id' => '',
        'gowa_admin_bidang_phones' => '081234567890',
    ]);

    Http::fake([
        'http://gowa-v8.internal:3000/app/devices' => Http::response(['message' => 'Not Found'], 404),
        'http://gowa-v8.internal:3000/devices' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                [
                    'id' => 'default',
                    'display_name' => 'WA DISPUSPA',
                    'phone_number' => '6281122334455',
                    'is_connected' => true,
                    'is_loggedIn' => true,
                ],
            ],
        ], 200),
    ]);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->getJson(route('superadmin.gowa.status'))
        ->assertOk()
        ->assertJsonPath('connected', true)
        ->assertJsonPath('phone', '6281122334455')
        ->assertJsonPath('account_name', 'WA DISPUSPA');

    $cfg = app(GowaSettingService::class)->config();
    expect($cfg['account_connected'])->toBeTrue();
    expect($cfg['account_phone'])->toBe('6281122334455');
    expect($cfg['account_name'])->toBe('WA DISPUSPA');

    // 2. /devices hanya mengembalikan id tanpa phone_number -> lanjut otomatis ke /devices/{id}/status
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa-nested.internal:3000',
        'gowa_device_id' => '',
        'gowa_admin_bidang_phones' => '081234567890',
    ]);

    Http::fake([
        'http://gowa-nested.internal:3000/app/devices' => Http::response(['message' => 'Not Found'], 404),
        'http://gowa-nested.internal:3000/devices' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                [
                    'id' => 'default',
                    'name' => 'WA Kantor',
                ],
            ],
        ], 200),
        'http://gowa-nested.internal:3000/devices/default/status' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'id' => 'default',
                'name' => 'WA Kantor',
                'phone_number' => '6285566778899',
                'state' => 'logged_in',
            ],
        ], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->getJson(route('superadmin.gowa.status'))
        ->assertOk()
        ->assertJsonPath('connected', true)
        ->assertJsonPath('phone', '6285566778899')
        ->assertJsonPath('account_name', 'WA Kantor');
});

test('gowa http 400 response is summarized as nomor tidak ada di whatsapp', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureGowaEnabled();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response([
            'message' => 'recipient is not on WhatsApp: 6285786326451',
        ], 400),
    ]);

    $result = app(GowaNotificationService::class)->sendMessage('6285786326451', 'Halo');

    expect($result)->toBe([
        'ok' => false,
        'status' => 400,
        'error' => 'Nomor tidak ada di Whatsapp',
    ]);
});

test('all gowa notifications are logged with status, type, filterable in settings page, and recent test logs exposed', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    configureGowaEnabled();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::sequence()
            ->push(['code' => 'SUCCESS', 'message' => 'ok'], 200)
            ->push(['code' => 'SUCCESS', 'message' => 'ok'], 200)
            ->push(['code' => 'SUCCESS', 'message' => 'ok'], 200)
            ->push(['message' => 'recipient is not on WhatsApp: 6285786326451'], 400),
    ]);

    // 1. Uji coba kirim via controller
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.test'), [
            'test_phone' => '0812-1111-2222',
            'test_message' => 'Pesan uji coba riwayat',
        ])
        ->assertRedirect(route('superadmin.gowa.edit'))
        ->assertSessionHas('success');

    // 2. Klaim perpustakaan baru -> 2 penerima Admin Bidang
    $perpus = Perpustakaan::factory()->create(['nama' => 'Perpus Riwayat Test']);
    $claim = PerpustakaanClaimRequest::create([
        'user_id' => $mitra->id,
        'perpustakaan_id' => $perpus->id,
        'status' => 'pending',
    ]);
    app(GowaNotificationService::class)->notifyAdminBidangNewClaim($claim);

    // 3. Pengiriman gagal HTTP 400 -> diringkas menjadi "Nomor tidak ada di Whatsapp"
    app(GowaNotificationService::class)->sendMessage('6285786326451', 'Pesan gagal cek log', [
        'notification_type' => GowaNotificationLog::TYPE_GENERAL,
        'recipient_name' => 'Nomor Uji Gagal',
    ]);

    expect(GowaNotificationLog::count())->toBe(4);
    expect(GowaNotificationLog::where('status', GowaNotificationLog::STATUS_SENT)->count())->toBe(3);
    expect(GowaNotificationLog::where('status', GowaNotificationLog::STATUS_FAILED)->count())->toBe(1);

    $failedLog = GowaNotificationLog::where('status', GowaNotificationLog::STATUS_FAILED)->firstOrFail();
    expect($failedLog->error_message)->toBe('Nomor tidak ada di Whatsapp');
    expect($failedLog->http_status)->toBe(400);

    // Halaman GOWA menampilkan notificationStats dan notificationLogs (termasuk terkirim & gagal)
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Gowa/Index')
            ->where('notificationStats.total', 4)
            ->where('notificationStats.sent', 3)
            ->where('notificationStats.failed', 1)
            ->has('notificationLogs.data', 4)
            ->missing('recentTestLogs')
        );

    // Filter notif_type = test menampilkan riwayat uji coba
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit', [
            'tab' => 'notif',
            'notif_type' => GowaNotificationLog::TYPE_TEST,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificationLogs.data', 1)
            ->where('notificationLogs.data.0.notification_type', GowaNotificationLog::TYPE_TEST)
            ->where('notificationLogs.data.0.phone', '6281211112222')
            ->where('notificationLogs.data.0.status', GowaNotificationLog::STATUS_SENT)
        );

    // Filter notif_status = failed menampilkan pengiriman gagal beserta ringkasan error
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit', [
            'tab' => 'notif',
            'notif_status' => GowaNotificationLog::STATUS_FAILED,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificationLogs.data', 1)
            ->where('notificationLogs.data.0.status', GowaNotificationLog::STATUS_FAILED)
            ->where('notificationLogs.data.0.error_message', 'Nomor tidak ada di Whatsapp')
        );

    // Filter notif_type, notif_status, notif_search bekerja akurat
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit', [
            'tab' => 'notif',
            'notif_type' => GowaNotificationLog::TYPE_CLAIM_NEW,
            'notif_status' => GowaNotificationLog::STATUS_SENT,
            'notif_search' => 'Perpus Riwayat',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificationLogs.data', 2)
            ->where('notificationLogs.data.0.notification_type', GowaNotificationLog::TYPE_CLAIM_NEW)
            ->where('notificationLogs.data.0.type_label', 'Klaim Perpustakaan')
        );
});
