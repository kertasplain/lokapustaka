<?php

use App\Enums\UserRole;
use App\Models\MitraActivationLog;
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

    // Cross-device flow: WhatsApp link preview bot must NOT start the 10-minute timer
    $this->withHeaders(['User-Agent' => 'WhatsApp/2.23.20.0'])
        ->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'ready')
        );
    expect($user->fresh()->activation_link_opened_at)->toBeNull();

    // Real browser open starts the 10-minute timer
    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0'])
        ->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'ready')
            ->where('userName', 'AHMAD DAHLAN')
            ->where('userEmail', 'ahmad@example.com')
            ->where('whatsappNumber', '6285611112222')
            ->where('isAuthenticated', false)
            ->where('expiryMinutes', 10)
            ->where('expiresAt', fn (string $val) => $val !== '')
        );

    // GET must not activate (safe against link preview crawlers), and records opened_at
    expect($user->fresh()->email_verified_at)->toBeNull();
    expect($user->fresh()->activation_link_opened_at)->not->toBeNull();

    // POST auto-logs in newly activated Mitra and redirects straight to dashboard
    $this->post($signedUrl)
        ->assertRedirect(route('mitra.dashboard'))
        ->assertSessionHas('success');

    $this->assertAuthenticatedAs($user->fresh());
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    Event::assertDispatched(Verified::class, fn (Verified $event) => $event->user->id === $user->id);

    // Re-opening link while authenticated redirects straight to dashboard
    $this->get($signedUrl)->assertRedirect(route('mitra.dashboard'));

    // Re-opening link as guest shows already_verified
    $this->post('/logout');
    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'already_verified')
        );

    // Inertia POST uses 409 X-Inertia-Location full-page redirect (prevents white modal overlay)
    $user2 = User::factory()->mitra()->unverified()->create([
        'email' => 'budi.same@example.com',
        'whatsapp_number' => '6285633334444',
    ]);
    $user2->assignRole(UserRole::Mitra->value);
    $signedUrl2 = app(GowaNotificationService::class)->buildMitraActivationUrl($user2);

    $this->actingAs($user2)
        ->withHeaders(['X-Inertia' => 'true'])
        ->post($signedUrl2)
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', route('mitra.dashboard'));

    expect($user2->fresh()->email_verified_at)->not->toBeNull();
});

test('activation link expires 10 minutes after being opened and resets on resend', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    enableGowaForActivation();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $user = User::factory()->mitra()->unverified()->create([
        'email' => 'expire10@example.com',
        'whatsapp_number' => '6285712340000',
    ]);
    $user->assignRole(UserRole::Mitra->value);

    $signedUrl = app(GowaNotificationService::class)->buildMitraActivationUrl($user);

    // First open starts the 10-minute window
    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'ready')
        );

    // After 11 minutes, link is expired
    $this->travel(11)->minutes();

    $this->get($signedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'expired')
        );

    $this->post($signedUrl)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');

    expect($user->fresh()->email_verified_at)->toBeNull();

    // Resend resets activation_link_opened_at so new link works again
    $this->actingAs($user)
        ->post(route('mitra.activation.resend'), [
            'whatsapp_number' => '085712340000',
        ])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'activation-link-sent');

    expect($user->fresh()->activation_link_opened_at)->toBeNull();

    $newSignedUrl = app(GowaNotificationService::class)->buildMitraActivationUrl($user->fresh());
    $this->get($newSignedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ActivateAccount')
            ->where('state', 'ready')
        );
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

    $logs = MitraActivationLog::query()->where('user_id', $user->id)->orderBy('id')->get();
    expect($logs)->toHaveCount(2);
    expect($logs[0]->trigger_type)->toBe(MitraActivationLog::TRIGGER_RESEND);
    expect($logs[0]->status)->toBe(MitraActivationLog::STATUS_FAILED);
    expect($logs[0]->http_status)->toBe(400);
    expect($logs[0]->error_message)->toBe('Nomor tidak ada di Whatsapp');
    expect($logs[1]->trigger_type)->toBe(MitraActivationLog::TRIGGER_RESEND);
    expect($logs[1]->status)->toBe(MitraActivationLog::STATUS_SENT);
    expect($logs[1]->http_status)->toBe(200);
});

test('gowa settings page displays activation history logs with filters and admin resend', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    enableGowaForActivation();

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();

    // Register triggers 'register' -> 'sent' log
    $this->post('/register', [
        'name' => 'Mitra Log Sent',
        'email' => 'log.sent@example.com',
        'whatsapp_number' => '081211112222',
        'terms' => true,
    ])->assertRedirect(route('verification.notice'));

    $mitra = User::where('email', 'log.sent@example.com')->firstOrFail();
    expect(MitraActivationLog::where('user_id', $mitra->id)->where('trigger_type', 'register')->where('status', 'sent')->exists())->toBeTrue();

    // Disable GOWA -> skipped log
    app(GowaSettingService::class)->update([
        'gowa_enabled' => false,
        'gowa_base_url' => 'http://gowa.internal:3000',
    ]);
    $skippedUser = User::factory()->mitra()->unverified()->create([
        'name' => 'MITRA SKIPPED',
        'email' => 'skipped@example.com',
        'whatsapp_number' => '6281200001111',
    ]);
    $skippedUser->assignRole(UserRole::Mitra->value);
    app(GowaNotificationService::class)->sendMitraActivationLink($skippedUser, MitraActivationLog::TRIGGER_REGISTER);

    expect(MitraActivationLog::where('user_id', $skippedUser->id)->where('status', 'skipped')->exists())->toBeTrue();

    // Re-enable GOWA for admin resend
    enableGowaForActivation();

    // Non-superadmin cannot resend from superadmin endpoint
    $this->flushSession();
    $this->actingAs($adminBidang, 'sanctum')
        ->post(route('superadmin.gowa.activation-resend', $mitra))
        ->assertForbidden();

    // Superadmin views history & stats
    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit', ['tab' => 'riwayat']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Gowa/Index')
            ->where('activationStats.total', 2)
            ->where('activationStats.sent', 1)
            ->where('activationStats.skipped', 1)
            ->has('activationLogs.data', 2)
            ->where('logFilters.tab', 'riwayat')
        );

    // Superadmin filters by status & search
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.gowa.edit', ['tab' => 'riwayat', 'log_status' => 'skipped', 'log_search' => 'skipped']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('activationLogs.data', 1)
            ->where('activationLogs.data.0.user_email', 'skipped@example.com')
            ->where('activationLogs.data.0.can_resend', true)
        );

    // Superadmin resends activation link -> logs trigger_type 'admin'
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.gowa.activation-resend', $mitra))
        ->assertRedirect(route('superadmin.gowa.edit', ['tab' => 'riwayat']))
        ->assertSessionHas('success');

    expect(MitraActivationLog::where('user_id', $mitra->id)->where('trigger_type', 'admin')->where('status', 'sent')->exists())->toBeTrue();
});
