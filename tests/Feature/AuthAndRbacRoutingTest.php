<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;

function mockGoogleProvider(SocialiteUserContract|Throwable $result): void
{
    $provider = Mockery::mock(Provider::class);

    if ($result instanceof Throwable) {
        $provider->shouldReceive('user')->once()->andThrow($result);
    } else {
        $provider->shouldReceive('user')->once()->andReturn($result);
    }

    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
}

function makeFakeGoogleUser(string $id, string $email, string $name = 'Mitra Google'): SocialiteUserContract
{
    $googleUser = Mockery::mock(SocialiteUserContract::class);
    $googleUser->shouldReceive('getId')->andReturn($id);
    $googleUser->shouldReceive('getEmail')->andReturn($email);
    $googleUser->shouldReceive('getName')->andReturn($name);
    $googleUser->shouldReceive('getNickname')->andReturn($name);

    return $googleUser;
}

test('google redirect route redirects to google oauth url', function () {
    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('redirect')->once()->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));
    Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
});

test('google callback creates new mitra user and redirects to mitra dashboard', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    mockGoogleProvider(makeFakeGoogleUser('google-new-123', 'mitra.baru@gmail.com', 'Perpustakaan Harapan'));

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('mitra.dashboard'));
    $this->assertAuthenticated();

    $user = User::where('email', 'mitra.baru@gmail.com')->firstOrFail();
    expect($user->google_id)->toBe('google-new-123');
    expect(Hash::check(User::DEFAULT_MITRA_PASSWORD, (string) $user->password))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->role)->toBe(UserRole::Mitra);
    expect($user->hasRole(UserRole::Mitra->value))->toBeTrue();

    $this->post('/logout');
    $this->post('/login', [
        'email' => 'mitra.baru@gmail.com',
        'password' => User::DEFAULT_MITRA_PASSWORD,
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user->fresh());
});

test('manual mitra registration sets default password dispuspajaya without requiring password input', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $this->post('/register', [
        'name' => 'Mitra Baru Manual',
        'email' => 'mitra.manual@example.com',
        'whatsapp_number' => '081234567890',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'mitra.manual@example.com')->firstOrFail();
    expect($user->name)->toBe('MITRA BARU MANUAL');
    expect($user->whatsapp_number)->toBe('6281234567890');
    expect($user->email_verified_at)->toBeNull();
    expect($user->role)->toBe(UserRole::Mitra);
    expect(Hash::check(User::DEFAULT_MITRA_PASSWORD, (string) $user->password))->toBeTrue();

    // Setelah aktivasi, login normal mengarah ke dashboard
    $user->markEmailAsVerified();

    $this->post('/logout');
    $this->post('/login', [
        'email' => 'mitra.manual@example.com',
        'password' => 'dispuspajaya',
    ])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user->fresh());
});

test('google callback links google id for existing mitra without duplicating user', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $existing = User::where('email', 'mitra@sitemo.test')->firstOrFail();
    $initialCount = User::count();

    mockGoogleProvider(makeFakeGoogleUser('google-link-456', 'mitra@sitemo.test', 'Mitra Lama'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('mitra.dashboard'));

    $this->assertAuthenticatedAs($existing->fresh());
    expect(User::count())->toBe($initialCount);
    expect($existing->fresh()->google_id)->toBe('google-link-456');
});

test('google callback blocks superadmin admin bidang and pustakawan accounts with helpful message and login email', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    mockGoogleProvider(makeFakeGoogleUser('google-admin-1', 'SUPERADMIN@SITEMO.TEST', 'Superadmin'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Superadmin')
            && str_contains($message, 'superadmin@sitemo.test'))
        ->assertSessionHas('login_email', 'superadmin@sitemo.test');

    $this->assertGuest();
    expect(User::where('email', 'superadmin@sitemo.test')->firstOrFail()->google_id)->toBeNull();

    mockGoogleProvider(makeFakeGoogleUser('google-admin-2', 'bidang.perpustakaan@sitemo.test', 'Admin Bidang'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Admin Bidang Perpustakaan')
            && str_contains($message, 'bidang.perpustakaan@sitemo.test'))
        ->assertSessionHas('login_email', 'bidang.perpustakaan@sitemo.test');

    $this->assertGuest();
    expect(User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail()->google_id)->toBeNull();

    mockGoogleProvider(makeFakeGoogleUser('google-pustakawan-1', 'pustakawan@sitemo.test', 'Pustakawan'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Pustakawan')
            && str_contains($message, 'pustakawan@sitemo.test'))
        ->assertSessionHas('login_email', 'pustakawan@sitemo.test');

    $this->assertGuest();
    expect(User::where('email', 'pustakawan@sitemo.test')->firstOrFail()->google_id)->toBeNull();
});

test('google callback handles oauth exception gracefully', function () {
    mockGoogleProvider(new RuntimeException('OAuth failed'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
});

test('standard email password login works for admins and rejects null password google user', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $this->post('/login', [
        'email' => 'superadmin@sitemo.test',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
    $this->post('/logout');

    $this->post('/login', [
        'email' => 'bidang.perpustakaan@sitemo.test',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
    $this->post('/logout');

    User::factory()->mitra()->create([
        'email' => 'google.only@gmail.com',
        'google_id' => 'google-only-999',
        'password' => null,
    ]);

    $this->post('/login', [
        'email' => 'google.only@gmail.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('dashboard route redirects users to their role specific dashboard', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)->get(route('dashboard'))->assertRedirect(route('superadmin.dashboard'));
    $this->flushSession();
    $this->actingAs($adminBidang)->get(route('dashboard'))->assertRedirect(route('bidang.dashboard'));
    $this->flushSession();
    $this->actingAs($mitra)->get(route('dashboard'))->assertRedirect(route('mitra.dashboard'));
});

test('role middleware isolates superadmin bidang and mitra dashboard routes', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
    $this->actingAs($superadmin)->get(route('bidang.dashboard'))->assertForbidden();
    $this->actingAs($superadmin)->get(route('mitra.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminBidang)->get(route('bidang.dashboard'))->assertOk();
    $this->actingAs($adminBidang)->get(route('superadmin.dashboard'))->assertForbidden();
    $this->actingAs($adminBidang)->get(route('mitra.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('mitra.dashboard'))->assertOk();
    $this->actingAs($mitra)->get(route('superadmin.dashboard'))->assertForbidden();
    $this->actingAs($mitra)->get(route('bidang.dashboard'))->assertForbidden();
});

test('login and register pages return anti-cache headers and vary x-inertia', function () {
    foreach (['login', 'register'] as $routeName) {
        $this->flushHeaders();
        $response = $this->get(route($routeName))->assertOk();

        expect($response->headers->get('Vary'))->toContain('X-Inertia');
        expect($response->headers->get('Cache-Control'))->toContain('no-store');
        expect($response->headers->get('Pragma'))->toBe('no-cache');

        $inertiaVersion = $response->viewData('page')['version'] ?? hash_file('xxh128', public_path('build/manifest.json'));

        $inertiaResponse = $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
        ])->get(route($routeName))
            ->assertOk()
            ->assertHeader('X-Inertia', 'true');

        expect($inertiaResponse->headers->get('Vary'))->toContain('X-Inertia');
        expect($inertiaResponse->headers->get('Cache-Control'))->toContain('no-store');
        expect($inertiaResponse->headers->get('Pragma'))->toBe('no-cache');
    }
});
