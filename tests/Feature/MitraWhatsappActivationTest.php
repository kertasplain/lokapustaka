<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function enableGowaForActivation(): void
{
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_username' => 'admin',
        'gowa_password' => 'secret',
        'gowa_timeout' => 10,
    ]);
}

test('registration validates required and valid whatsapp number without accepting group jid', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $this->post('/register', [
        'name' => 'Mitra Tanpa WA',
        'email' => 'tanpa.wa@example.com',
        'terms' => true,
    ])->assertSessionHasErrors('whatsapp_number');

    $this->post('/register', [
        'name' => 'Mitra WA Grup',
        'email' => 'grup.wa@example.com',
        'whatsapp_number' => '120363021234567890@g.us',
        'terms' => true,
    ])->assertSessionHasErrors('whatsapp_number');

    $this->post('/register', [
        'name' => 'Mitra WA Pendek',
        'email' => 'pendek.wa@example.com',
        'whatsapp_number' => '08123',
        'terms' => true,
    ])->assertSessionHasErrors('whatsapp_number');

    expect(User::where('email', 'tanpa.wa@example.com')->exists())->toBeFalse();
});

test('manual registration sends signed whatsapp activation link and blocks dashboard until activated', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    enableGowaForActivation();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $this->post('/register', [
        'name' => 'Siti Aminah',
        'email' => 'siti.aminah@example.com',
        'whatsapp_number' => '0812-3456-7890',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'activation-link-sent');

    $user = User::where('email', 'siti.aminah@example.com')->firstOrFail();
    expect($user->whatsapp_number)->toBe('6281234567890');
    expect($user->email_verified_at)->toBeNull();
    expect($user->role)->toBe(UserRole::Mitra);

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'SITI AMINAH')
        && str_contains($request['message'], 'siti.aminah@example.com')
        && str_contains($request['message'], User::DEFAULT_MITRA_PASSWORD)
        && str_contains($request['message'], '/aktivasi-akun/'.$user->id.'/'));

    // Sebelum aktivasi, dashboard & halaman mitra terkunci
    $this->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/VerifyEmail')
            ->where('whatsappNumber', '6281234567890')
            ->where('userEmail', 'siti.aminah@example.com')
        );

    $this->get(route('mitra.dashboard'))->assertRedirect(route('verification.notice'));
});

test('activation signed link renders confirmation on GET without mutating and activates on POST for guest and authenticated users', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    Event::fake([Verified::class]);

    $user = User::factory()->mitra()->unverified()->create([
        'name' => 'AHMAD DAHLAN',
        'email' => 'ahmad@example.com',
        'whatsapp_number' => '6285611112222',
    ]);
    $user->assignRole(UserRole::Mitra->value);

    $signedUrl = app(GowaNotificationService::class)->buildMitraActivationUrl($user);

    // Cross-device flow (guest clicking from phone WhatsApp)
    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'ready')
            ->where('userName', 'AHMAD DAHLAN')
            ->where('userEmail', 'ahmad@example.com')
            ->where('whatsappNumber', '6285611112222')
            ->where('isAuthenticated', false)
        );

    // GET must not activate (safe against WhatsApp link preview crawler)
    expect($user->fresh()->email_verified_at)->toBeNull();

    $this->post($signedUrl)
        ->assertRedirect(route('login'))
        ->assertSessionHas('login_email', 'ahmad@example.com')
        ->assertSessionHas('success');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatched(Verified::class, fn (Verified $event) => $event->user->id === $user->id);

    // Re-opening link shows already_verified
    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'already_verified')
        );

    // Same-device authenticated activation redirects straight to dashboard
    $user2 = User::factory()->mitra()->unverified()->create([
        'email' => 'budi.same@example.com',
        'whatsapp_number' => '6285633334444',
    ]);
    $user2->assignRole(UserRole::Mitra->value);
    $signedUrl2 = app(GowaNotificationService::class)->buildMitraActivationUrl($user2);

    $this->actingAs($user2)
        ->post($signedUrl2)
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    expect($user2->fresh()->email_verified_at)->not->toBeNull();
});

test('tampered or expired activation link is rejected', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $user = User::factory()->mitra()->unverified()->create([
        'email' => 'tamper@example.com',
        'whatsapp_number' => '6281234567899',
    ]);

    $expiredUrl = URL::temporarySignedRoute(
        'mitra.activation.show',
        now()->subMinute(),
        [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ],
    );

    $this->get($expiredUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'invalid')
        );

    $this->post($expiredUrl)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    expect($user->fresh()->email_verified_at)->toBeNull();

    $tamperedUrl = route('mitra.activation.show', [
        'id' => $user->id,
        'hash' => sha1('other@example.com'),
        'signature' => 'invalid-sig',
    ]);

    $this->get($tamperedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'invalid')
        );
});

test('resend endpoint updates whatsapp number and surfaces gowa http 400 error', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    enableGowaForActivation();

    $user = User::factory()->mitra()->unverified()->create([
        'email' => 'resend@example.com',
        'whatsapp_number' => '6281111111111',
    ]);
    $user->assignRole(UserRole::Mitra->value);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::sequence()
            ->push(['message' => 'recipient is not on WhatsApp'], 400)
            ->push(['code' => 'SUCCESS'], 200),
    ]);

    // First resend returns friendly WhatsApp 400 error
    $this->actingAs($user)
        ->post(route('mitra.activation.resend'), [
            'whatsapp_number' => '085786326451',
        ])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('activation_error', 'Nomor tidak ada di Whatsapp');

    expect($user->fresh()->whatsapp_number)->toBe('6285786326451');

    // Second resend with corrected number succeeds
    $this->actingAs($user->fresh())
        ->post(route('mitra.activation.resend'), [
            'whatsapp_number' => '081299998888',
        ])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'activation-link-sent');

    expect($user->fresh()->whatsapp_number)->toBe('6281299998888');
    Http::assertSentCount(2);
});
