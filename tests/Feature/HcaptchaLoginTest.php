<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\HcaptchaSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('only superadmin can manage hcaptcha settings and secret key is encrypted and never leaked', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.hcaptcha.edit'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->put(route('superadmin.hcaptcha.update'), ['hcaptcha_enabled' => true])->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.hcaptcha.edit'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.hcaptcha.update'), [
            'hcaptcha_enabled' => true,
            'hcaptcha_site_key' => '10000000-ffff-ffff-ffff-000000000001',
            'hcaptcha_secret_key' => 'ES_secret_super_rahasia_123',
        ])
        ->assertRedirect(route('superadmin.hcaptcha.edit'))
        ->assertSessionHas('success');

    // Secret key tersimpan terenkripsi di database
    $rawSecret = SiteSetting::where('key', 'hcaptcha_secret_key')->value('value');
    expect($rawSecret)->not->toBe('ES_secret_super_rahasia_123');
    expect(Crypt::decryptString($rawSecret))->toBe('ES_secret_super_rahasia_123');

    // Halaman Superadmin tidak membocorkan plaintext secret key
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.hcaptcha.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Hcaptcha/Index')
            ->where('hcaptcha.hcaptcha_enabled', true)
            ->where('hcaptcha.hcaptcha_site_key', '10000000-ffff-ffff-ffff-000000000001')
            ->where('hcaptcha.has_secret_key', true)
            ->where('hcaptcha.is_configured', true)
            ->where('hcaptcha.is_ready', true)
            ->missing('hcaptcha.hcaptcha_secret_key')
        );

    // Halaman publik /login hanya menerima site_key, bukan secret key
    auth('web')->logout();
    $this->app['auth']->forgetGuards();
    $this->flushSession();

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('authFeatures.hcaptcha_enabled', true)
            ->where('authFeatures.hcaptcha_site_key', '10000000-ffff-ffff-ffff-000000000001')
            ->missing('authFeatures.hcaptcha_secret_key')
        );

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('siteSettings.hcaptcha_secret_key')
            ->missing('siteSettings.hcaptcha_site_key')
            ->missing('authFeatures.hcaptcha_secret_key')
        );
});

test('login works without hcaptcha token when disabled', function () {
    $user = User::factory()->create();

    app(HcaptchaSettingService::class)->update([
        'hcaptcha_enabled' => false,
        'hcaptcha_site_key' => '10000000-ffff-ffff-ffff-000000000001',
        'hcaptcha_secret_key' => 'ES_secret_super_rahasia_123',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('login validates hcaptcha token server-side when enabled and configured', function () {
    $user = User::factory()->create();

    app(HcaptchaSettingService::class)->update([
        'hcaptcha_enabled' => true,
        'hcaptcha_site_key' => '10000000-ffff-ffff-ffff-000000000001',
        'hcaptcha_secret_key' => 'ES_secret_super_rahasia_123',
    ]);

    // 1. Tanpa token -> ditolak validasi h-captcha-response
    $this->from('/login')
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
        ->assertSessionHasErrors('h-captcha-response');
    $this->assertGuest();

    // 2. Token tidak valid -> ditolak oleh server hCaptcha
    Http::fake([
        'https://api.hcaptcha.com/siteverify' => Http::sequence()
            ->push(['success' => false, 'error-codes' => ['invalid-input-response']], 200)
            ->push(['success' => true], 200),
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'h-captcha-response' => 'invalid-token',
        ])
        ->assertSessionHasErrors('h-captcha-response');
    $this->assertGuest();

    // 3. Token valid -> berhasil login dan redirect ke dashboard
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'h-captcha-response' => 'valid-token-123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.hcaptcha.com/siteverify'
        && $request['secret'] === 'ES_secret_super_rahasia_123'
        && $request['response'] === 'valid-token-123'
        && $request['sitekey'] === '10000000-ffff-ffff-ffff-000000000001');
});
