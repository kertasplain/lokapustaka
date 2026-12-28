<?php

use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\RedirectResponse;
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
    expect($user->password)->toBeNull();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->role)->toBe(UserRole::Mitra);
    expect($user->hasRole(UserRole::Mitra->value))->toBeTrue();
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

test('google callback blocks superadmin and admin kabupaten accounts', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    mockGoogleProvider(makeFakeGoogleUser('google-admin-1', 'superadmin@sitemo.test', 'Superadmin'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::where('email', 'superadmin@sitemo.test')->firstOrFail()->google_id)->toBeNull();

    mockGoogleProvider(makeFakeGoogleUser('google-admin-2', 'admin.kabupaten@sitemo.test', 'Admin Kab'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    $this->assertGuest();
    expect(User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail()->google_id)->toBeNull();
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
        'email' => 'admin.kabupaten@sitemo.test',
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
    $adminKabupaten = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)->get(route('dashboard'))->assertRedirect(route('superadmin.dashboard'));
    $this->flushSession();
    $this->actingAs($adminKabupaten)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    $this->flushSession();
    $this->actingAs($mitra)->get(route('dashboard'))->assertRedirect(route('mitra.dashboard'));
});

test('role middleware and kabupaten scope isolate dashboard routes', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminKabupaten = User::where('email', 'admin.kabupaten@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)->get(route('superadmin.dashboard'))->assertOk();
    $this->actingAs($superadmin)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($superadmin)->get(route('mitra.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminKabupaten)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($adminKabupaten)->get(route('superadmin.dashboard'))->assertForbidden();
    $this->actingAs($adminKabupaten)->get(route('mitra.dashboard'))->assertForbidden();

    $adminWithoutKabupaten = User::factory()->create([
        'role' => UserRole::AdminKabupaten,
        'kabupaten_id' => null,
    ]);
    $adminWithoutKabupaten->assignRole(UserRole::AdminKabupaten->value);

    $this->flushSession();
    $this->actingAs($adminWithoutKabupaten)->get(route('admin.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('mitra.dashboard'))->assertOk();
    $this->actingAs($mitra)->get(route('superadmin.dashboard'))->assertForbidden();
    $this->actingAs($mitra)->get(route('admin.dashboard'))->assertForbidden();

    $kabupaten = Kabupaten::where('kode', '3578')->firstOrFail();
    $adminWithKabupaten = User::factory()->adminKabupaten($kabupaten)->create();
    $adminWithKabupaten->assignRole(UserRole::AdminKabupaten->value);

    $this->flushSession();
    $this->actingAs($adminWithKabupaten)->get(route('admin.dashboard'))->assertOk();
});
