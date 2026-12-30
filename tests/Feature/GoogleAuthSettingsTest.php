<?php

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\GoogleAuthSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;

test('only superadmin can access and save google auth settings and secret is encrypted and never leaked', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.google-auth.edit'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->put(route('superadmin.google-auth.update'), ['google_auth_enabled' => false])->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.google-auth.edit'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.google-auth.update'), [
            'google_auth_enabled' => true,
            'google_auth_client_id' => '123456-magelang.apps.googleusercontent.com',
            'google_auth_client_secret' => 'GOCSPX-super-secret-value',
            'google_auth_redirect_uri' => 'https://sitemo.magelangkab.go.id/auth/google/callback',
        ])
        ->assertRedirect(route('superadmin.google-auth.edit'));

    // Client Secret tersimpan terenkripsi
    $rawSecret = SiteSetting::where('key', 'google_auth_client_secret')->value('value');
    expect($rawSecret)->not->toBe('GOCSPX-super-secret-value');
    expect(Crypt::decryptString($rawSecret))->toBe('GOCSPX-super-secret-value');

    // Props Superadmin tidak mengembalikan secret plaintext
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.google-auth.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/GoogleAuth/Index')
            ->where('googleAuth.google_auth_enabled', true)
            ->where('googleAuth.google_auth_client_id', '123456-magelang.apps.googleusercontent.com')
            ->where('googleAuth.has_db_client_secret', true)
            ->where('googleAuth.is_configured', true)
            ->missing('googleAuth.google_auth_client_secret')
        );

    // Kredensial tidak bocor ke shared props siteSettings di halaman publik
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('siteSettings.google_auth_enabled')
            ->missing('siteSettings.google_auth_client_id')
            ->missing('siteSettings.google_auth_client_secret')
            ->missing('siteSettings.google_auth_redirect_uri')
        );
});

test('enabling google auth requires client id and secret and saving blank secret preserves existing secret', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    config()->set('services.google', [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '',
    ]);

    // Mengaktifkan tanpa Client ID & Secret harus gagal validasi
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.google-auth.update'), [
            'google_auth_enabled' => true,
            'google_auth_client_id' => '',
            'google_auth_client_secret' => '',
        ])
        ->assertSessionHasErrors(['google_auth_client_id', 'google_auth_client_secret']);

    // Simpan kredensial valid
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.google-auth.update'), [
            'google_auth_enabled' => true,
            'google_auth_client_id' => 'client-id-1.apps.googleusercontent.com',
            'google_auth_client_secret' => 'GOCSPX-original',
        ])
        ->assertRedirect(route('superadmin.google-auth.edit'));

    // Simpan ulang tanpa mengisi secret -> secret lama tetap dipertahankan
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.google-auth.update'), [
            'google_auth_enabled' => true,
            'google_auth_client_id' => 'client-id-2.apps.googleusercontent.com',
            'google_auth_client_secret' => '',
        ])
        ->assertRedirect(route('superadmin.google-auth.edit'));

    $cfg = app(GoogleAuthSettingService::class)->config();
    expect($cfg['client_id'])->toBe('client-id-2.apps.googleusercontent.com');
    expect($cfg['client_secret'])->toBe('GOCSPX-original');

    // Nonaktifkan sekaligus hapus secret
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.google-auth.update'), [
            'google_auth_enabled' => false,
            'google_auth_client_id' => '',
            'clear_client_secret' => true,
        ])
        ->assertRedirect(route('superadmin.google-auth.edit'));

    $cfgAfterClear = app(GoogleAuthSettingService::class)->config();
    expect($cfgAfterClear['enabled'])->toBeFalse();
    expect($cfgAfterClear['db_client_secret'])->toBe('');
});

test('runtime google oauth config is applied from superadmin settings on redirect', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    app(GoogleAuthSettingService::class)->update([
        'google_auth_enabled' => true,
        'google_auth_client_id' => 'db-client-id.apps.googleusercontent.com',
        'google_auth_client_secret' => 'GOCSPX-db-secret',
        'google_auth_redirect_uri' => 'https://example.go.id/auth/google/callback',
    ]);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth');

    expect(config('services.google.client_id'))->toBe('db-client-id.apps.googleusercontent.com');
    expect(config('services.google.client_secret'))->toBe('GOCSPX-db-secret');
    expect(config('services.google.redirect'))->toBe('https://example.go.id/auth/google/callback');
});

test('disabled google auth blocks oauth routes and exposes false flag to login and register pages', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    app(GoogleAuthSettingService::class)->update([
        'google_auth_enabled' => false,
    ]);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', false)
        );

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', false)
        );
});

test('unconfigured google auth redirects gracefully with error flash message', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    config()->set('services.google', [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '',
    ]);

    app(GoogleAuthSettingService::class)->update([
        'google_auth_enabled' => true,
        'google_auth_client_id' => '',
        'clear_client_secret' => true,
    ]);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', false)
        );

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', false)
        );

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', false)
        );
});

test('configured and enabled google auth exposes true flag on welcome login and register pages', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    app(GoogleAuthSettingService::class)->update([
        'google_auth_enabled' => true,
        'google_auth_client_id' => 'configured-id.apps.googleusercontent.com',
        'google_auth_client_secret' => 'GOCSPX-configured-secret',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', true)
        );

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', true)
        );

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('authFeatures.google_enabled', true)
        );
});
