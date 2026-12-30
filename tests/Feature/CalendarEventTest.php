<?php

use App\Enums\UserRole;
use App\Models\CalendarEvent;
use App\Models\User;
use App\Services\GowaSettingService;
use App\Services\InlisliteSettingService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed([
        WilayahSeeder::class,
        RolePermissionSeeder::class,
    ]);
});

afterEach(function () {
    Carbon::setTestNow();
});

function configureGowaForCalendarEvents(string $phones = '081234567890, 081298765432'): void
{
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'https://gowa.test',
        'gowa_username' => '',
        'gowa_password' => '',
        'gowa_device_id' => 'device-test',
        'gowa_admin_bidang_phones' => $phones,
        'gowa_timeout' => 10,
    ]);
}

test('pustakawan redirects from dashboard to pustakawan summary dashboard and isolates access', function () {
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    CalendarEvent::create([
        'judul' => 'WORKSHOP PUSTAKAWAN',
        'kategori' => 'PELATIHAN',
        'lokasi' => 'AULA DISPUSPA',
        'tanggal_mulai' => now('Asia/Jakarta')->addDay()->toDateString(),
        'is_published' => true,
        'created_by' => $pustakawan->id,
    ]);

    $this->actingAs($pustakawan)
        ->get(route('dashboard'))
        ->assertRedirect(route('pustakawan.dashboard'));

    $this->actingAs($pustakawan)
        ->get(route('pustakawan.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('isPustakawanDashboard', true)
            ->has('inlisliteSummary')
            ->has('rekapMagelang')
            ->where('eventSummary.upcoming', 1)
            ->missing('inlisliteSummary.ssh_host')
            ->missing('inlisliteSummary.ssh_password')
            ->missing('inlisliteSummary.ssh_private_key')
            ->missing('inlisliteSummary.db_password')
        );

    $this->flushSession();
    $this->actingAs($superadmin)->get(route('pustakawan.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminBidang)->get(route('pustakawan.dashboard'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)->get(route('pustakawan.dashboard'))->assertForbidden();
});

test('pustakawan with extra bidang permissions still redirects to pustakawan dashboard with inlislite sync summary', function () {
    $role = Role::where('name', UserRole::Pustakawan->value)->firstOrFail();
    $role->givePermissionTo(['perpustakaan.badge', 'dashboard.view-bidang', 'dashboard.view-global']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    app(InlisliteSettingService::class)->saveSyncSnapshot([
        'perpustakaan_nama' => 'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG',
        'perpustakaan_npp' => '3308083E1019857',
        'judul_buku' => 26886,
        'eksemplar_buku' => 46007,
        'koleksi_digital' => 0,
        'total_anggota' => 17259,
        'anggota_baru_bulan_ini' => 385,
        'kunjungan_hari_ini' => 71,
        'kunjungan_perorangan_hari_ini' => 71,
        'kunjungan_rombongan_hari_ini' => 0,
        'kunjungan_bulan_ini' => 2192,
        'kunjungan_perorangan_bulan_ini' => 1118,
        'kunjungan_rombongan_bulan_ini' => 1074,
        'jumlah_rombongan_bulan_ini' => 27,
        'kunjungan_tahun_ini' => 57093,
        'peminjaman_aktif' => 1193,
        'jatuh_tempo_h1' => 0,
        'terlambat' => 1156,
        'sirkulasi_bulan_ini' => 168,
    ]);

    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();

    $this->actingAs($pustakawan)
        ->get(route('dashboard'))
        ->assertRedirect(route('pustakawan.dashboard'));

    $this->actingAs($pustakawan)
        ->get(route('pustakawan.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('isPustakawanDashboard', true)
            ->where('canVerifyPerpustakaan', true)
            ->where('inlisliteSummary.has_sync_data', true)
            ->where('inlisliteSummary.eksemplar_buku', 46007)
            ->where('inlisliteSummary.kunjungan_hari_ini', 71)
            ->where('inlisliteSummary.kunjungan_bulan_ini', 2192)
            ->where('inlisliteSummary.kunjungan_tahun_ini', 57093)
            ->where('inlisliteSummary.peminjaman_aktif', 1193)
        );
});

test('only pustakawan and superadmin can access calendar event management routes', function () {
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)
        ->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('CalendarEvent/Manage'));

    $this->flushSession();
    $this->actingAs($pustakawan)
        ->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('CalendarEvent/Manage'));

    $this->flushSession();
    $this->actingAs($adminBidang)
        ->get(route('events.index'))
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($adminBidang)
        ->post(route('events.store'), [
            'judul' => 'Event Terlarang',
            'kategori' => 'LITERASI',
            'lokasi' => 'Aula',
            'tanggal_mulai' => now('Asia/Jakarta')->addDay()->toDateString(),
        ])
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)
        ->get(route('events.index'))
        ->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra)
        ->post(route('events.store'), [
            'judul' => 'Event Mitra',
            'kategori' => 'LITERASI',
            'lokasi' => 'Aula',
            'tanggal_mulai' => now('Asia/Jakarta')->addDay()->toDateString(),
        ])
        ->assertForbidden();
});

test('superadmin can create user with pustakawan role', function () {
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $this->actingAs($superadmin)
        ->post(route('superadmin.users.store'), [
            'name' => 'Pustakawan Baru',
            'email' => 'pustakawan.baru@sitemo.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_name' => UserRole::Pustakawan->value,
        ])
        ->assertRedirect(route('superadmin.users.index'));

    $created = User::where('email', 'pustakawan.baru@sitemo.test')->firstOrFail();
    expect($created->role)->toBe(UserRole::Pustakawan);
    expect($created->hasRole(UserRole::Pustakawan->value))->toBeTrue();
    expect($created->canManageEvents())->toBeTrue();
});

test('creating upcoming published event uppercases text and sends gowa whatsapp notification with 5s delay', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    configureGowaForCalendarEvents('081234567890, 081298765432');

    Sleep::fake();
    Http::fake([
        'https://gowa.test/send/message' => Http::response(['status' => 'ok'], 200),
    ]);

    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();

    $this->actingAs($pustakawan)
        ->post(route('events.store'), [
            'judul' => 'Workshop Literasi Digital',
            'kategori' => 'pelatihan',
            'lokasi' => 'Aula Dispuspa Magelang',
            'penyelenggara' => 'Bidang Perpustakaan',
            'deskripsi' => 'Pelatihan pengelolaan perpustakaan desa',
            'tanggal_mulai' => '2026-12-31',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '12:00',
            'is_published' => true,
            'send_notification' => true,
        ])
        ->assertRedirect();

    $event = CalendarEvent::firstOrFail();

    expect($event->judul)->toBe('WORKSHOP LITERASI DIGITAL');
    expect($event->kategori)->toBe('PELATIHAN');
    expect($event->lokasi)->toBe('AULA DISPUSPA MAGELANG');
    expect($event->penyelenggara)->toBe('BIDANG PERPUSTAKAAN');
    expect($event->deskripsi)->toBe('PELATIHAN PENGELOLAAN PERPUSTAKAAN DESA');
    expect($event->notified_created_at)->not->toBeNull();
    expect($event->created_by)->toBe($pustakawan->id);

    Http::assertSentCount(2);
    Http::assertSent(fn (HttpRequest $req) => $req->url() === 'https://gowa.test/send/message'
        && $req['phone'] === '6281234567890'
        && str_contains($req['message'], 'WORKSHOP LITERASI DIGITAL')
        && str_contains($req['message'], 'AULA DISPUSPA MAGELANG'));
    Http::assertSent(fn (HttpRequest $req) => $req->url() === 'https://gowa.test/send/message'
        && $req['phone'] === '6281298765432');

    Sleep::assertSleptTimes(1);
    Sleep::assertSequence([
        Sleep::for(5)->seconds(),
    ]);
});

test('draft or past events do not trigger whatsapp notification on create', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    configureGowaForCalendarEvents('081234567890');

    Http::fake();

    $pustakawan = User::where('email', 'pustakawan@sitemo.test')->firstOrFail();

    $this->actingAs($pustakawan)
        ->post(route('events.store'), [
            'judul' => 'Draft Event',
            'kategori' => 'LITERASI',
            'lokasi' => 'Aula',
            'tanggal_mulai' => '2026-12-31',
            'is_published' => false,
            'send_notification' => true,
        ])
        ->assertRedirect();

    $this->actingAs($pustakawan)
        ->post(route('events.store'), [
            'judul' => 'Event Lampau',
            'kategori' => 'RAPAT',
            'lokasi' => 'Ruang Rapat',
            'tanggal_mulai' => '2026-12-20',
            'is_published' => true,
            'send_notification' => true,
        ])
        ->assertRedirect();

    Http::assertNothingSent();
    expect(CalendarEvent::whereNotNull('notified_created_at')->count())->toBe(0);
});

test('superadmin can update, manually notify, and delete calendar event', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    configureGowaForCalendarEvents('081234567890');

    Http::fake([
        'https://gowa.test/send/message' => Http::response(['status' => 'ok'], 200),
    ]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $event = CalendarEvent::create([
        'judul' => 'PAMERAN BUKU LAMA',
        'kategori' => 'PAMERAN',
        'lokasi' => 'HALAMAN DISPUSPA',
        'tanggal_mulai' => '2027-01-05',
        'is_published' => false,
        'created_by' => $superadmin->id,
    ]);

    $this->actingAs($superadmin)
        ->put(route('events.update', $event), [
            'judul' => 'Pameran Buku Nusantara',
            'kategori' => 'pameran',
            'lokasi' => 'Gedung Perpustakaan Daerah',
            'tanggal_mulai' => '2027-01-06',
            'is_published' => true,
        ])
        ->assertRedirect();

    $event->refresh();
    expect($event->judul)->toBe('PAMERAN BUKU NUSANTARA');
    expect($event->lokasi)->toBe('GEDUNG PERPUSTAKAAN DAERAH');
    expect($event->is_published)->toBeTrue();
    expect($event->notified_created_at)->not->toBeNull();

    $this->actingAs($superadmin)
        ->post(route('events.notify', $event))
        ->assertRedirect();

    $event->refresh();
    expect($event->notified_upcoming_at)->not->toBeNull();

    Http::assertSentCount(2);

    $this->actingAs($superadmin)
        ->delete(route('events.destroy', $event))
        ->assertRedirect();

    expect(CalendarEvent::find($event->id))->toBeNull();
});

test('upcoming reminder command sends digest idempotently with 5s delay and respects 07:30 wib schedule', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 7, 29, 0, 'Asia/Jakarta'));
    configureGowaForCalendarEvents('081234567890, 081298765432');

    Sleep::fake();
    Http::fake([
        'https://gowa.test/send/message' => Http::response(['status' => 'ok'], 200),
    ]);

    $event = CalendarEvent::create([
        'judul' => 'LOMBA BERCERITA SD',
        'kategori' => 'LOMBA',
        'lokasi' => 'AULA DISPUSPA',
        'tanggal_mulai' => '2026-12-31',
        'waktu_mulai' => '08:30',
        'is_published' => true,
    ]);

    CalendarEvent::create([
        'judul' => 'DRAFT EVENT BESOK',
        'kategori' => 'LOMBA',
        'lokasi' => 'AULA DISPUSPA',
        'tanggal_mulai' => '2026-12-31',
        'is_published' => false,
    ]);

    $this->artisan('events:notify-upcoming --scheduled')->assertSuccessful();
    Http::assertNothingSent();

    Carbon::setTestNow(Carbon::create(2026, 12, 30, 7, 30, 0, 'Asia/Jakarta'));
    $this->artisan('events:notify-upcoming --scheduled')->assertSuccessful();

    Http::assertSentCount(2);
    Http::assertSent(fn (HttpRequest $req) => $req['phone'] === '6281234567890'
        && str_contains($req['message'], 'LOMBA BERCERITA SD')
        && ! str_contains($req['message'], 'DRAFT EVENT BESOK')
        && str_contains($req['message'], 'Besok'));
    Sleep::assertSleptTimes(1);
    Sleep::assertSequence([Sleep::for(5)->seconds()]);

    expect($event->fresh()->notified_upcoming_at)->not->toBeNull();

    // Idempotent second run does not resend
    $this->artisan('events:notify-upcoming --days=1')->assertSuccessful();
    Http::assertSentCount(2);
});

test('public calendar page displays only published events', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));

    CalendarEvent::create([
        'judul' => 'FESTIVAL LITERASI MAGELANG',
        'kategori' => 'LITERASI',
        'lokasi' => 'LAPANGAN DRH. SOEPARDI',
        'tanggal_mulai' => '2026-12-31',
        'is_published' => true,
    ]);

    CalendarEvent::create([
        'judul' => 'RAPAT INTERNAL DRAFT',
        'kategori' => 'RAPAT',
        'lokasi' => 'RUANG KEPALA DINAS',
        'tanggal_mulai' => '2026-12-31',
        'is_published' => false,
    ]);

    $this->get(route('kalender-event.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('CalendarEvent/PublicIndex')
            ->has('monthEvents', 1)
            ->where('monthEvents.0.judul', 'FESTIVAL LITERASI MAGELANG')
            ->has('upcomingEvents', 1)
            ->where('upcomingEvents.0.judul', 'FESTIVAL LITERASI MAGELANG'));
});
