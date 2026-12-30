<?php

use App\Models\InlisliteReminderLog;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\EnvFileService;
use App\Services\GowaSettingService;
use App\Services\InlisliteSettingService;
use App\Services\InlisliteSshClient;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->tempEnvPath = tempnam(sys_get_temp_dir(), 'sitemo_env_');
    file_put_contents($this->tempEnvPath, "APP_NAME=SITEMO\n");
    config()->set('services.inlislite.ssh_host', '');
    $this->app->singleton(EnvFileService::class, fn (): EnvFileService => new EnvFileService($this->tempEnvPath));
});

afterEach(function (): void {
    if (isset($this->tempEnvPath) && is_file($this->tempEnvPath)) {
        @unlink($this->tempEnvPath);
    }
});

function configureInlislite(): void
{
    app(InlisliteSettingService::class)->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '08:00',
        'inlislite_days_before' => 1,
        'inlislite_ssh_host' => '192.168.10.20',
        'inlislite_ssh_port' => 22,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_ssh_password' => 'ssh-secret-pass',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => 3306,
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
        'inlislite_db_password' => 'db-secret-pass',
        'inlislite_mysql_binary' => 'mysql',
    ]);
}

function configureGowaForReminder(): void
{
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081234567890',
    ]);
}

test('only superadmin can access inlislite settings and secrets are encrypted and never leaked', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    $this->actingAs($adminBidang, 'sanctum')->get(route('superadmin.inlislite.edit'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->postJson(route('superadmin.inlislite.test-connection'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->postJson(route('superadmin.inlislite.preview'))->assertForbidden();
    $this->actingAs($adminBidang, 'sanctum')->post(route('superadmin.inlislite.send'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->get(route('superadmin.inlislite.edit'))->assertForbidden();

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.inlislite.update'), [
            'inlislite_enabled' => true,
            'inlislite_send_time' => '08:30',
            'inlislite_days_before' => 1,
            'inlislite_ssh_host' => '10.10.10.5',
            'inlislite_ssh_port' => 2222,
            'inlislite_ssh_username' => 'perpus',
            'inlislite_ssh_auth_type' => 'key',
            'inlislite_ssh_password' => 'PassSshRahasia',
            'inlislite_ssh_private_key' => 'PRIVATE-KEY-CONTENT',
            'inlislite_db_host' => '127.0.0.1',
            'inlislite_db_port' => 3306,
            'inlislite_db_database' => 'inlislite_v3',
            'inlislite_db_username' => 'inlis_ro',
            'inlislite_db_password' => 'PassDbRahasia',
            'inlislite_mysql_binary' => 'mysql',
        ])
        ->assertRedirect(route('superadmin.inlislite.edit'));

    // SSH host disimpan ke .env, dikosongkan dari site_settings, dan tidak pernah dikembalikan ke frontend
    $envService = app(EnvFileService::class);
    expect($envService->get('INLISLITE_SSH_HOST'))->toBe('10.10.10.5');
    expect((string) SiteSetting::where('key', 'inlislite_ssh_host')->value('value'))->toBe('');

    // Secret tersimpan terenkripsi di database
    expect(Crypt::decryptString(SiteSetting::where('key', 'inlislite_ssh_password')->value('value')))->toBe('PassSshRahasia');
    expect(Crypt::decryptString(SiteSetting::where('key', 'inlislite_ssh_private_key')->value('value')))->toBe('PRIVATE-KEY-CONTENT');
    expect(Crypt::decryptString(SiteSetting::where('key', 'inlislite_db_password')->value('value')))->toBe('PassDbRahasia');

    // Secret & IP SSH tidak dikembalikan ke props Superadmin
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Inlislite/Index')
            ->where('inlislite.inlislite_enabled', true)
            ->where('inlislite.has_ssh_host', true)
            ->where('inlislite.ssh_host_in_env', true)
            ->where('inlislite.has_ssh_password', true)
            ->where('inlislite.has_ssh_private_key', true)
            ->where('inlislite.has_db_password', true)
            ->missing('inlislite.inlislite_ssh_host')
            ->missing('inlislite.inlislite_ssh_password')
            ->missing('inlislite.inlislite_ssh_private_key')
            ->missing('inlislite.inlislite_db_password')
        );

    // Menyimpan ulang tanpa mengisi inlislite_ssh_host tidak menghapus nilai di .env
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.inlislite.update'), [
            'inlislite_enabled' => true,
            'inlislite_send_time' => '09:00',
            'inlislite_days_before' => 1,
            'inlislite_ssh_host' => '',
            'inlislite_ssh_port' => 2222,
            'inlislite_ssh_username' => 'perpus',
            'inlislite_ssh_auth_type' => 'key',
            'inlislite_db_host' => '127.0.0.1',
            'inlislite_db_port' => 3306,
            'inlislite_db_database' => 'inlislite_v3',
            'inlislite_db_username' => 'inlis_ro',
            'inlislite_mysql_binary' => 'mysql',
        ])
        ->assertRedirect(route('superadmin.inlislite.edit'));

    expect($envService->get('INLISLITE_SSH_HOST'))->toBe('10.10.10.5');

    // Mengedit langsung file .env terbaca oleh InlisliteSettingService
    file_put_contents($this->tempEnvPath, "APP_NAME=SITEMO\nINLISLITE_SSH_HOST=10.20.30.40\n");
    app(InlisliteSettingService::class)->forget();
    expect(app(InlisliteSettingService::class)->config()['ssh_host'])->toBe('10.20.30.40');

    // Secret tidak bocor ke halaman publik
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('siteSettings.inlislite_ssh_host')
            ->missing('siteSettings.inlislite_ssh_password')
            ->missing('siteSettings.inlislite_db_password')
        );
});

test('superadmin can test ssh and mysql connection to inlislite v3.3', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureInlislite();

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'ActualReturn IS NULL') && ! str_contains($cmd, "ActualReturn = ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => "inlislite_v3\t42\n",
            'stderr' => '',
            'error' => null,
        ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    $this->actingAs($superadmin, 'sanctum')
        ->postJson(route('superadmin.inlislite.test-connection'))
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('database', 'inlislite_v3')
        ->assertJsonPath('active_loans', 42);
});

test('preview groups multiple books per member and send dispatches consolidated whatsapp reminders idempotently', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureInlislite();
    configureGowaForReminder();

    $targetDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');
    $tsv = implode("\n", [
        "101\tMBR001\tBudi Santoso\t081234567890\tLaskar Pelangi\tBC001\t{$targetDate}\t2026-12-24",
        "102\tMBR001\tBudi Santoso\t081234567890\tBumi Manusia\tBC002\t{$targetDate}\t2026-12-24",
        "103\tMBR002\tSiti Aminah\t\tNegeri 5 Menara\tBC003\t{$targetDate}\t2026-12-23",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->times(3)
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'ActualReturn IS NULL') && str_contains($cmd, 'cli.LoanDate') && ! str_contains($cmd, "ActualReturn = ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => $tsv,
            'stderr' => '',
            'error' => null,
        ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // 1. Preview menggabungkan 2 buku MBR001 menjadi 1 item beserta tanggal peminjaman
    $this->actingAs($superadmin, 'sanctum')
        ->postJson(route('superadmin.inlislite.preview'), ['due_date' => $targetDate])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('total_members', 2)
        ->assertJsonPath('total_books', 3)
        ->assertJsonPath('items.0.member_no', 'MBR001')
        ->assertJsonPath('items.0.books_count', 2)
        ->assertJsonPath('items.0.loan_date_formatted', '24/12/2026')
        ->assertJsonPath('items.0.books.0.loan_date', '2026-12-24')
        ->assertJsonPath('items.0.normalized_phone', '6281234567890')
        ->assertJsonPath('items.1.member_no', 'MBR002')
        ->assertJsonPath('items.1.has_valid_phone', false);

    // 2. Send mengirim 1 pesan WA ke MBR001 dan mencatat gagal untuk MBR002 (tanpa HP)
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => $targetDate])
        ->assertRedirect(route('superadmin.inlislite.edit'))
        ->assertSessionHas('success');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], 'Budi Santoso')
        && str_contains($request['message'], 'Laskar Pelangi')
        && str_contains($request['message'], 'Bumi Manusia')
        && str_contains($request['message'], '24/12/2026'));

    expect(InlisliteReminderLog::where('member_no', 'MBR001')->where('status', 'sent')->exists())->toBeTrue();
    expect(InlisliteReminderLog::where('member_no', 'MBR002')->where('status', 'failed')->exists())->toBeTrue();

    // 3. Pengiriman kedua tanpa force melewati MBR001 (idempoten, tidak kirim WA ulang)
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => $targetDate])
        ->assertRedirect(route('superadmin.inlislite.edit'))
        ->assertSessionHas('success');

    Http::assertSentCount(1);
});

test('artisan command inlislite send reminders supports manual and scheduled modes', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    configureInlislite();
    configureGowaForReminder();

    $targetDate = '2026-12-31';
    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->once()->andReturn([
        'ok' => true,
        'exit_code' => 0,
        'stdout' => "201\tMBR010\tDewi Lestari\t085511223344\tSupernova\tBC010\t{$targetDate}\n",
        'stderr' => '',
        'error' => null,
    ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // Scheduled mode di luar jam kirim tidak memanggil SSH
    app(InlisliteSettingService::class)->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '23:59',
        'inlislite_days_before' => 1,
        'inlislite_ssh_host' => '192.168.10.20',
        'inlislite_ssh_port' => 22,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => 3306,
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
    ]);

    $this->artisan('inlislite:send-reminders', ['--scheduled' => true])
        ->assertSuccessful();
    Http::assertSentCount(0);

    // Manual mode dengan --date mengirim pesan
    $this->artisan('inlislite:send-reminders', ['--date' => $targetDate])
        ->assertSuccessful();
    Http::assertSentCount(1);
});

test('superadmin can sync library metrics and monthly visits from inlislite v3.3 via ssh', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    // RBAC
    $this->actingAs($adminBidang, 'sanctum')->post(route('superadmin.inlislite.sync-data'))->assertForbidden();
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->post(route('superadmin.inlislite.sync-data'))->assertForbidden();

    configureInlislite();

    $target = Perpustakaan::factory()->verified()->create([
        'npp' => '3308083E1019857',
        'nama' => 'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG',
        'jenis_perpustakaan' => 'umum',
        'jumlah_judul_buku' => 100,
        'jumlah_eksemplar_buku' => 200,
        'jumlah_koleksi_digital' => 0,
        'jumlah_anggota' => 10,
        'jumlah_pengunjung_bulanan' => 0,
    ]);

    $now = now('Asia/Jakarta');
    $prevMonth = $now->copy()->subMonth();

    $metricsTsv = implode("\n", [
        "judul_buku\t25123",
        "eksemplar_buku\t48900",
        "koleksi_digital\t315",
        "total_anggota\t16250",
        "kunjungan_perorangan_hari_ini\t120",
        "kunjungan_rombongan_hari_ini\t25",
        "kunjungan_perorangan_bulan_ini\t2400",
        "kunjungan_rombongan_bulan_ini\t440",
        "jumlah_rombongan_bulan_ini\t12",
        "kunjungan_perorangan_tahun_ini\t27000",
        "kunjungan_rombongan_tahun_ini\t4200",
        "anggota_baru_bulan_ini\t98",
        "peminjaman_aktif\t412",
        "jatuh_tempo_h1\t17",
        "terlambat\t23",
        "sirkulasi_bulan_ini\t1105",
    ]);

    $monthlyTsv = implode("\n", [
        "visit\t{$prevMonth->year}\t{$prevMonth->month}\t2200",
        "group_visit\t{$prevMonth->year}\t{$prevMonth->month}\t410",
        "member\t{$prevMonth->year}\t{$prevMonth->month}\t84",
        "visit\t{$now->year}\t{$now->month}\t2400",
        "group_visit\t{$now->year}\t{$now->month}\t440",
        "member\t{$now->year}\t{$now->month}\t98",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'catalogs') && str_contains($cmd, 'groupguesses') && str_contains($cmd, 'CountPersonel') && ! str_contains($cmd, "= ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => $metricsTsv,
            'stderr' => '',
            'error' => null,
        ]);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'memberguesses') && str_contains($cmd, 'groupguesses') && ! str_contains($cmd, "= ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => $monthlyTsv,
            'stderr' => '',
            'error' => null,
        ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.sync-data'))
        ->assertRedirect(route('superadmin.inlislite.edit'))
        ->assertSessionHas('success');

    $target->refresh();
    expect($target->jumlah_judul_buku)->toBe(25123);
    expect($target->jumlah_eksemplar_buku)->toBe(48900);
    expect($target->jumlah_koleksi_digital)->toBe(315);
    expect($target->jumlah_anggota)->toBe(16250);
    expect($target->jumlah_pengunjung_bulanan)->toBe(2840);

    $rekapBulanLalu = KunjunganBulanan::query()
        ->where('perpustakaan_id', $target->id)
        ->where('tahun', $prevMonth->year)
        ->where('bulan', $prevMonth->month)
        ->firstOrFail();
    expect($rekapBulanLalu->jumlah_kunjungan)->toBe(2610);

    $rekapBulanIni = KunjunganBulanan::query()
        ->where('perpustakaan_id', $target->id)
        ->where('tahun', $now->year)
        ->where('bulan', $now->month)
        ->firstOrFail();
    expect($rekapBulanIni->jumlah_kunjungan)->toBe(2840);
    expect($rekapBulanIni->jumlah_anggota_baru)->toBe(98);
    expect($rekapBulanIni->catatan)->toBe('SINKRONISASI OTOMATIS INLISLITE V3.3');

    // Snapshot tersimpan & tampil di halaman Superadmin INLISLite
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('inlislite.last_sync_summary.judul_buku', 25123)
            ->where('inlislite.last_sync_summary.kunjungan_hari_ini', 145)
            ->where('inlislite.last_sync_summary.kunjungan_bulan_ini', 2840)
            ->where('inlislite.last_sync_summary.kunjungan_perorangan_bulan_ini', 2400)
            ->where('inlislite.last_sync_summary.kunjungan_rombongan_bulan_ini', 440)
            ->where('inlislite.last_sync_summary.kunjungan_tahun_ini', 31200)
            ->where('inlislite.last_sync_summary.peminjaman_aktif', 412)
        );

    // Statistik publik menampilkan kunjungan bulan ini terbaru
    $this->get(route('statistik.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('publicStats.kunjungan_bulan_ini', 2840)
        );
});

test('artisan command inlislite sync library data works properly', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureInlislite();

    Perpustakaan::factory()->verified()->create([
        'npp' => '3308083E1019857',
        'nama' => 'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG',
        'jenis_perpustakaan' => 'umum',
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->twice()->andReturn(
        ['ok' => true, 'exit_code' => 0, 'stdout' => "judul_buku\t1000\neksemplar_buku\t2000\nkunjungan_bulan_ini\t500\n", 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => '', 'stderr' => '', 'error' => null],
    );
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    $this->artisan('inlislite:sync-library-data')->assertSuccessful();
    expect(Perpustakaan::where('npp', '3308083E1019857')->firstOrFail()->jumlah_judul_buku)->toBe(1000);
});

test('sending inlislite reminders waits 5 seconds between different whatsapp numbers and skips delay for invalid phones', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureInlislite();
    configureGowaForReminder();
    Sleep::fake();

    $targetDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');
    $tsv = implode("\n", [
        "301\tMBR101\tAndi Wijaya\t081211112222\tBuku A\tBC101\t{$targetDate}\t2026-12-24",
        "302\tMBR102\tTanpa Nomor\t\tBuku B\tBC102\t{$targetDate}\t2026-12-24",
        "303\tMBR103\tCitra Dewi\t081333334444\tBuku C\tBC103\t{$targetDate}\t2026-12-25",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->once()->andReturn([
        'ok' => true,
        'exit_code' => 0,
        'stdout' => $tsv,
        'stderr' => '',
        'error' => null,
    ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => $targetDate])
        ->assertRedirect(route('superadmin.inlislite.edit'))
        ->assertSessionHas('success');

    Http::assertSentCount(2);
    Sleep::assertSequence([
        Sleep::for(5)->seconds(),
    ]);
});

test('daily report at 16:00 wib sends today visits loans and registrations to admin bidang with 5s delay and idempotency', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);

    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    $adminBidang = User::where('email', 'bidang.perpustakaan@sitemo.test')->firstOrFail();
    $mitra = User::where('email', 'mitra@sitemo.test')->firstOrFail();

    // RBAC
    $this->actingAs($adminBidang, 'sanctum')->post(route('superadmin.inlislite.send-daily-report'))->assertForbidden();
    $this->flushSession();
    $this->actingAs($mitra, 'sanctum')->post(route('superadmin.inlislite.send-daily-report'))->assertForbidden();

    configureInlislite();
    configureGowaForReminder();
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => "081234567890\n120363021234567890@g.us",
    ]);

    Sleep::fake();

    // Backdate mitra seed ke kemarin agar yang terhitung hanya 2 pendaftar hari ini
    $mitra->forceFill(['created_at' => Carbon::create(2026, 12, 29, 10, 0, 0, 'Asia/Jakarta')])->save();

    // Buat 2 pendaftar akun mitra baru hari ini (2026-12-30 10:00 WIB)
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    User::factory()->mitra()->create(['email' => 'mitra.baru1@example.com']);
    User::factory()->mitra()->create(['email' => 'mitra.baru2@example.com']);

    $dailyTsv = implode("\n", [
        "kunjungan_perorangan_hari_ini\t85",
        "kunjungan_rombongan_hari_ini\t40",
        "jumlah_rombongan_hari_ini\t2",
        "peminjaman_hari_ini\t33",
        "peminjam_hari_ini\t19",
        "pendaftar_hari_ini\t7",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'memberguesses') && str_contains($cmd, 'groupguesses') && str_contains($cmd, 'collectionloanitems') && str_contains($cmd, 'members') && ! str_contains($cmd, "= ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => $dailyTsv,
            'stderr' => '',
            'error' => null,
        ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // 1. Pukul 15:59 WIB -> tidak mengirim
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 15, 59, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(0);

    // 2. Pukul 16:00 WIB -> mengirim ke 2 penerima Admin Bidang dengan jeda 5 detik
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 16, 0, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();

    Http::assertSentCount(2);
    Sleep::assertSequence([
        Sleep::for(5)->seconds(),
    ]);
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], '30/12/2026')
        && str_contains($request['message'], '125 orang')
        && str_contains($request['message'], 'Perorangan: 85 orang')
        && str_contains($request['message'], 'Rombongan: 40 orang (2 rombongan)')
        && str_contains($request['message'], '33 buku (19 peminjam)')
        && str_contains($request['message'], 'Anggota Baru INLISLite: 7 orang')
        && str_contains($request['message'], 'Akun Mitra SITEMO: 2 akun'));
    Http::assertSent(fn (Request $request) => $request['phone'] === '120363021234567890@g.us');

    // 3. Dipanggil lagi pukul 16:00 WIB pada tanggal yang sama -> idempoten (tidak kirim ganda)
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(2);

    Carbon::setTestNow();
});
