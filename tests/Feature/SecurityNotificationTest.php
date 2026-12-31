<?php

use App\Models\GowaNotificationLog;
use App\Models\User;
use App\Services\GowaSettingService;
use App\Services\HcaptchaSettingService;
use App\Services\SecurityNotificationSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

function setupGowaAndSecurityNotif(array $overrides = []): void
{
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081111111111',
    ]);

    app(SecurityNotificationSettingService::class)->update(array_merge([
        'security_notif_enabled' => true,
        'security_notif_recipients' => '081299990000',
        'security_notif_login_enabled' => true,
        'security_notif_login_scope' => 'all',
        'security_notif_bot_enabled' => true,
        'security_notif_foreign_ip_enabled' => true,
        'security_notif_foreign_ip_mode' => 'foreign_country',
        'security_notif_allowed_countries' => 'ID',
        'security_notif_trusted_ips' => '103.123.45.0/24',
        'security_notif_foreign_ip_scope' => 'sensitive',
        'security_notif_cooldown_minutes' => 15,
    ], $overrides));
}

test('only superadmin can configure security notifications and send test alert to editable recipients', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.security-notifications.edit'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->put(route('superadmin.security-notifications.update'), [])->assertForbidden();
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.security-notifications.edit'))->assertForbidden();

    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081111111111',
    ]);

    Sleep::fake();
    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.security-notifications.update'), [
            'security_notif_enabled' => true,
            'security_notif_recipients' => "081299990001\n120363021234567890@g.us",
            'security_notif_login_enabled' => true,
            'security_notif_login_scope' => 'admin',
            'security_notif_bot_enabled' => true,
            'security_notif_foreign_ip_enabled' => true,
            'security_notif_foreign_ip_mode' => 'foreign_country',
            'security_notif_allowed_countries' => 'id, sg',
            'security_notif_trusted_ips' => '103.123.45.0/24',
            'security_notif_foreign_ip_scope' => 'sensitive',
            'security_notif_cooldown_minutes' => 20,
        ])
        ->assertRedirect(route('superadmin.security-notifications.edit'))
        ->assertSessionHas('success');

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.security-notifications.test'))
        ->assertRedirect(route('superadmin.security-notifications.edit'))
        ->assertSessionHas('success');

    Http::assertSentCount(2);
    Sleep::assertSequence([Sleep::for(5)->seconds()]);
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990001' && str_contains($r['message'], 'Uji Coba Notifikasi Keamanan'));
    Http::assertSent(fn (Request $r) => $r['phone'] === '120363021234567890@g.us');

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.security-notifications.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/SecurityNotification/Index')
            ->where('securityNotif.security_notif_enabled', true)
            ->where('securityNotif.security_notif_login_scope', 'admin')
            ->where('securityNotif.security_notif_allowed_countries', 'ID, SG')
            ->where('recipientsCount', 2)
            ->where('logStats.total', 2)
            ->where('logStats.sent', 2)
        );
});

test('user login notifies superadmin recipient and respects login scope setting', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    setupGowaAndSecurityNotif(['security_notif_login_scope' => 'admin']);
    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // Login Mitra dilewati karena login_scope = admin
    $this->withHeaders(['CF-Connecting-IP' => '103.123.45.10', 'CF-IPCountry' => 'ID'])
        ->post('/login', [
            'email' => $mitra->email,
            'password' => 'password',
        ]);
    Http::assertSentCount(0);

    auth('web')->logout();
    $this->app['auth']->forgetGuards();
    $this->flushSession();

    // Login Superadmin mengirim notif ke nomor tujuan yang diedit
    $this->withHeaders([
        'CF-Connecting-IP' => '103.123.45.10',
        'CF-IPCountry' => 'ID',
        'User-Agent' => 'Mozilla/5.0 Chrome/130.0',
    ])->post('/login', [
        'email' => $superadmin->email,
        'password' => 'password',
    ]);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990000'
        && str_contains($r['message'], 'Notif Keamanan: Login Akun')
        && str_contains($r['message'], $superadmin->email)
        && str_contains($r['message'], '103.123.45.10'));

    expect(GowaNotificationLog::where('notification_type', GowaNotificationLog::TYPE_SECURITY_ALERT)->count())->toBe(1);
});

test('bot login attempts via honeypot and failed hcaptcha trigger cooldown-protected alert', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $user = User::factory()->create();

    setupGowaAndSecurityNotif();
    app(HcaptchaSettingService::class)->update([
        'hcaptcha_enabled' => true,
        'hcaptcha_site_key' => 'site-key-test',
        'hcaptcha_secret_key' => 'secret-key-test',
    ]);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // 1. Honeypot terisi -> ditolak dan mengirim peringatan bot
    $this->from('/login')
        ->withHeaders(['CF-Connecting-IP' => '185.10.10.5', 'CF-IPCountry' => 'ID'])
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'hp_confirm_code' => 'i-am-a-bot',
        ])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990000'
        && str_contains($r['message'], 'Percobaan Login Bot')
        && str_contains($r['message'], 'honeypot'));

    // 2. IP sama gagal hCaptcha dalam masa cooldown -> tidak spam WA
    $this->from('/login')
        ->withHeaders(['CF-Connecting-IP' => '185.10.10.5', 'CF-IPCountry' => 'ID'])
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertSessionHasErrors('h-captcha-response');

    Http::assertSentCount(1);

    // 3. IP berbeda gagal hCaptcha -> mengirim peringatan baru
    $this->from('/login')
        ->withHeaders(['CF-Connecting-IP' => '185.10.10.6', 'CF-IPCountry' => 'ID'])
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertSessionHasErrors('h-captcha-response');

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $r) => str_contains($r['message'], '185.10.10.6') && str_contains($r['message'], 'hCaptcha'));
});

test('foreign ip access alerts superadmin once per cooldown and ignores local, allowed country, and whitelisted ip', function () {
    setupGowaAndSecurityNotif();
    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // 1. Lokal / Privat -> diabaikan
    $this->get('/login')->assertOk();
    Http::assertSentCount(0);

    // 2. Negara diizinkan (ID) -> diabaikan
    $this->withHeaders(['CF-Connecting-IP' => '114.124.200.10', 'CF-IPCountry' => 'ID'])
        ->get('/login')
        ->assertOk();
    Http::assertSentCount(0);

    // 3. IP whitelist (103.123.45.0/24) walau header negara US -> diabaikan
    $this->withHeaders(['CF-Connecting-IP' => '103.123.45.99', 'CF-IPCountry' => 'US'])
        ->get('/login')
        ->assertOk();
    Http::assertSentCount(0);

    // 4. IP luar negeri (US) ke halaman sensitif /login -> kirim notif
    $this->withHeaders([
        'CF-Connecting-IP' => '45.33.32.156',
        'CF-IPCountry' => 'US',
        'User-Agent' => 'Mozilla/5.0',
    ])->get('/login')->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990000'
        && str_contains($r['message'], 'Akses IP Luar')
        && str_contains($r['message'], '45.33.32.156')
        && str_contains($r['message'], 'Amerika Serikat (US)'));

    // 5. Request kedua dari IP yang sama dalam masa cooldown -> tidak spam WA
    $this->withHeaders([
        'CF-Connecting-IP' => '45.33.32.156',
        'CF-IPCountry' => 'US',
        'User-Agent' => 'Mozilla/5.0',
    ])->get('/login')->assertOk();

    Http::assertSentCount(1);
});
