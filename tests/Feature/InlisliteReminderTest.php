<?php

use App\Models\GowaNotificationLog;
use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\InlisliteReminderLog;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\EnvFileService;
use App\Services\GowaSettingService;
use App\Services\InlisliteReminderService;
use App\Services\InlisliteSettingService;
use App\Services\InlisliteSshClient;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->tempEnvPath = tempnam(sys_get_temp_dir(), 'sitemo_env_');
    file_put_contents($this->tempEnvPath, "APP_NAME=SITEMO\n");
    config()->set('services.inlislite', [
        'ssh_host' => '',
        'ssh_port' => '',
        'ssh_username' => '',
        'ssh_auth_type' => '',
        'ssh_password' => '',
        'ssh_private_key' => '',
        'ssh_passphrase' => '',
        'db_host' => '',
        'db_port' => '',
        'db_database' => '',
        'db_username' => '',
        'db_password' => '',
        'mysql_binary' => '',
    ]);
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
    $envService = app(EnvFileService::class);
    $settingService = app(InlisliteSettingService::class);

    // Menyimpan seluruh 13 konfigurasi SSH & DB lewat service -> semua ditulis ke .env, kosong di site_settings
    $multilineKey = "-----BEGIN OPENSSH PRIVATE KEY-----\nLINE-ONE\nLINE-TWO\n-----END OPENSSH PRIVATE KEY-----";
    $settingService->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '08:30',
        'inlislite_days_before' => 1,
        'inlislite_ssh_host' => '10.10.10.5',
        'inlislite_ssh_port' => 2222,
        'inlislite_ssh_username' => 'perpus',
        'inlislite_ssh_auth_type' => 'key',
        'inlislite_ssh_password' => 'PassSshRahasia',
        'inlislite_ssh_private_key' => $multilineKey,
        'inlislite_ssh_passphrase' => 'PassphraseRahasia',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => 3306,
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'inlis_ro',
        'inlislite_db_password' => 'PassDbRahasia',
        'inlislite_mysql_binary' => 'mysql',
    ]);

    expect($envService->get('INLISLITE_SSH_HOST'))->toBe('10.10.10.5');
    expect($envService->get('INLISLITE_SSH_PORT'))->toBe('2222');
    expect($envService->get('INLISLITE_SSH_USERNAME'))->toBe('perpus');
    expect($envService->get('INLISLITE_SSH_AUTH_TYPE'))->toBe('key');
    expect($envService->get('INLISLITE_SSH_PASSWORD'))->toBe('PassSshRahasia');
    expect($envService->get('INLISLITE_SSH_PRIVATE_KEY'))->toBe($multilineKey);
    expect($envService->get('INLISLITE_SSH_PASSPHRASE'))->toBe('PassphraseRahasia');
    expect($envService->get('INLISLITE_DB_HOST'))->toBe('127.0.0.1');
    expect($envService->get('INLISLITE_DB_PORT'))->toBe('3306');
    expect($envService->get('INLISLITE_DB_DATABASE'))->toBe('inlislite_v3');
    expect($envService->get('INLISLITE_DB_USERNAME'))->toBe('inlis_ro');
    expect($envService->get('INLISLITE_DB_PASSWORD'))->toBe('PassDbRahasia');
    expect($envService->get('INLISLITE_MYSQL_BINARY'))->toBe('mysql');

    foreach ([
        'inlislite_ssh_host',
        'inlislite_ssh_port',
        'inlislite_ssh_username',
        'inlislite_ssh_auth_type',
        'inlislite_ssh_password',
        'inlislite_ssh_private_key',
        'inlislite_ssh_passphrase',
        'inlislite_db_host',
        'inlislite_db_port',
        'inlislite_db_database',
        'inlislite_db_username',
        'inlislite_db_password',
        'inlislite_mysql_binary',
    ] as $key) {
        expect((string) SiteSetting::where('key', $key)->value('value'))->toBe('');
    }

    // Halaman Superadmin hanya menerima flag status aman (tanpa nilai mentah SSH/DB)
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Superadmin/Inlislite/Index')
            ->where('inlislite.inlislite_enabled', true)
            ->where('inlislite.has_ssh_host', true)
            ->where('inlislite.ssh_host_in_env', true)
            ->where('inlislite.has_ssh_username', true)
            ->where('inlislite.ssh_auth_type_label', 'Private Key SSH')
            ->where('inlislite.has_ssh_auth', true)
            ->where('inlislite.ssh_config_in_env', true)
            ->where('inlislite.has_db_host', true)
            ->where('inlislite.has_db_database', true)
            ->where('inlislite.has_db_username', true)
            ->where('inlislite.db_config_in_env', true)
            ->where('inlislite.has_ssh_password', true)
            ->where('inlislite.has_ssh_private_key', true)
            ->where('inlislite.has_ssh_passphrase', true)
            ->where('inlislite.has_db_password', true)
            ->where('inlislite.is_configured', true)
            ->missing('inlislite.inlislite_ssh_host')
            ->missing('inlislite.inlislite_ssh_port')
            ->missing('inlislite.inlislite_ssh_username')
            ->missing('inlislite.inlislite_ssh_auth_type')
            ->missing('inlislite.inlislite_ssh_password')
            ->missing('inlislite.inlislite_ssh_private_key')
            ->missing('inlislite.inlislite_ssh_passphrase')
            ->missing('inlislite.inlislite_db_host')
            ->missing('inlislite.inlislite_db_port')
            ->missing('inlislite.inlislite_db_database')
            ->missing('inlislite.inlislite_db_username')
            ->missing('inlislite.inlislite_db_password')
            ->missing('inlislite.inlislite_mysql_binary')
        );

    // PUT lewat web menyimpan jadwal tanpa butuh field SSH/DB dan TIDAK bisa menimpa nilai di .env
    $this->actingAs($superadmin, 'sanctum')
        ->put(route('superadmin.inlislite.update'), [
            'inlislite_enabled' => true,
            'inlislite_send_time' => '09:00',
            'inlislite_days_before' => 2,
            'inlislite_ssh_host' => '99.99.99.99',
            'inlislite_ssh_username' => 'hacker',
            'inlislite_ssh_password' => 'hijacked',
            'inlislite_db_host' => '99.99.99.98',
            'inlislite_db_database' => 'evil_db',
            'inlislite_db_password' => 'evil_pass',
            'clear_ssh_password' => true,
            'clear_db_password' => true,
        ])
        ->assertRedirect(route('superadmin.inlislite.edit'));

    expect($envService->get('INLISLITE_SSH_HOST'))->toBe('10.10.10.5');
    expect($envService->get('INLISLITE_SSH_USERNAME'))->toBe('perpus');
    expect($envService->get('INLISLITE_SSH_PASSWORD'))->toBe('PassSshRahasia');
    expect($envService->get('INLISLITE_DB_HOST'))->toBe('127.0.0.1');
    expect($envService->get('INLISLITE_DB_DATABASE'))->toBe('inlislite_v3');
    expect($envService->get('INLISLITE_DB_PASSWORD'))->toBe('PassDbRahasia');
    expect($settingService->config()['send_time'])->toBe('09:00');
    expect($settingService->config()['days_before'])->toBe(2);

    // Mengedit langsung file .env terbaca oleh InlisliteSettingService
    file_put_contents($this->tempEnvPath, implode("\n", [
        'APP_NAME=SITEMO',
        'INLISLITE_SSH_HOST=10.20.30.40',
        'INLISLITE_SSH_PORT=2200',
        'INLISLITE_SSH_USERNAME=env_ssh_user',
        'INLISLITE_SSH_AUTH_TYPE=password',
        'INLISLITE_SSH_PASSWORD=EnvSshPass',
        'INLISLITE_SSH_PRIVATE_KEY="-----BEGIN KEY-----\nABC\n-----END KEY-----"',
        'INLISLITE_SSH_PASSPHRASE=EnvPassphrase',
        'INLISLITE_DB_HOST=10.20.30.41',
        'INLISLITE_DB_PORT=3307',
        'INLISLITE_DB_DATABASE=inlis_env',
        'INLISLITE_DB_USERNAME=env_reader',
        'INLISLITE_DB_PASSWORD=EnvPassword123',
        'INLISLITE_MYSQL_BINARY=/usr/bin/mariadb',
    ])."\n");
    $settingService->forget();
    $envCfg = $settingService->config();
    expect($envCfg['ssh_host'])->toBe('10.20.30.40');
    expect($envCfg['ssh_port'])->toBe(2200);
    expect($envCfg['ssh_username'])->toBe('env_ssh_user');
    expect($envCfg['ssh_auth_type'])->toBe('password');
    expect($envCfg['ssh_password'])->toBe('EnvSshPass');
    expect($envCfg['ssh_private_key'])->toBe("-----BEGIN KEY-----\nABC\n-----END KEY-----");
    expect($envCfg['ssh_passphrase'])->toBe('EnvPassphrase');
    expect($envCfg['db_host'])->toBe('10.20.30.41');
    expect($envCfg['db_port'])->toBe(3307);
    expect($envCfg['db_database'])->toBe('inlis_env');
    expect($envCfg['db_username'])->toBe('env_reader');
    expect($envCfg['db_password'])->toBe('EnvPassword123');
    expect($envCfg['mysql_binary'])->toBe('/usr/bin/mariadb');

    // Clear secrets secara programatik mengosongkan .env
    $settingService->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '09:00',
        'inlislite_days_before' => 1,
        'clear_ssh_password' => true,
        'clear_db_password' => true,
    ]);

    expect($envService->get('INLISLITE_SSH_PASSWORD'))->toBe('');
    expect($envService->get('INLISLITE_DB_PASSWORD'))->toBe('');
    expect($settingService->config()['ssh_password'])->toBe('');
    expect($settingService->config()['db_password'])->toBe('');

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
    $prevMonth = $now->copy()->subMonthNoOverflow();

    $metricsTsv = implode("\n", [
        "judul_buku\t25123",
        "eksemplar_buku\t48900",
        "koleksi_digital\t315",
        "total_anggota\t16250",
        "kunjungan_anggota_hari_ini\t45",
        "kunjungan_non_anggota_hari_ini\t75",
        "kunjungan_rombongan_hari_ini\t25",
        "jumlah_rombongan_hari_ini\t1",
        "kunjungan_anggota_bulan_ini\t900",
        "kunjungan_non_anggota_bulan_ini\t1500",
        "kunjungan_rombongan_bulan_ini\t440",
        "jumlah_rombongan_bulan_ini\t12",
        "kunjungan_anggota_tahun_ini\t10000",
        "kunjungan_non_anggota_tahun_ini\t17000",
        "kunjungan_rombongan_tahun_ini\t4200",
        "anggota_baru_bulan_ini\t98",
        "peminjaman_aktif\t412",
        "jatuh_tempo_h1\t17",
        "terlambat\t23",
        "sirkulasi_bulan_ini\t1105",
    ]);

    $monthlyTsv = implode("\n", [
        "member_visit\t{$prevMonth->year}\t{$prevMonth->month}\t800",
        "non_member_visit\t{$prevMonth->year}\t{$prevMonth->month}\t1400",
        "group_visit\t{$prevMonth->year}\t{$prevMonth->month}\t410",
        "member\t{$prevMonth->year}\t{$prevMonth->month}\t84",
        "member_visit\t{$now->year}\t{$now->month}\t900",
        "non_member_visit\t{$now->year}\t{$now->month}\t1500",
        "group_visit\t{$now->year}\t{$now->month}\t440",
        "member\t{$now->year}\t{$now->month}\t98",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'catalogs') && str_contains($cmd, "NULLIF(TRIM(NoAnggota), '')") && str_contains($cmd, 'groupguesses') && str_contains($cmd, 'CountPersonel') && ! str_contains($cmd, "= ''"))
        ->andReturn([
            'ok' => true,
            'exit_code' => 0,
            'stdout' => $metricsTsv,
            'stderr' => '',
            'error' => null,
        ]);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'memberguesses') && str_contains($cmd, "NULLIF(TRIM(NoAnggota), '')") && str_contains($cmd, 'groupguesses') && ! str_contains($cmd, "= ''"))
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
            ->where('inlislite.last_sync_summary.kunjungan_anggota_hari_ini', 45)
            ->where('inlislite.last_sync_summary.kunjungan_non_anggota_hari_ini', 75)
            ->where('inlislite.last_sync_summary.kunjungan_rombongan_hari_ini', 25)
            ->where('inlislite.last_sync_summary.kunjungan_bulan_ini', 2840)
            ->where('inlislite.last_sync_summary.kunjungan_anggota_bulan_ini', 900)
            ->where('inlislite.last_sync_summary.kunjungan_non_anggota_bulan_ini', 1500)
            ->where('inlislite.last_sync_summary.kunjungan_perorangan_bulan_ini', 2400)
            ->where('inlislite.last_sync_summary.kunjungan_rombongan_bulan_ini', 440)
            ->where('inlislite.last_sync_summary.kunjungan_tahun_ini', 31200)
            ->where('inlislite.last_sync_summary.kunjungan_anggota_tahun_ini', 10000)
            ->where('inlislite.last_sync_summary.kunjungan_non_anggota_tahun_ini', 17000)
            ->where('inlislite.last_sync_summary.kunjungan_rombongan_tahun_ini', 4200)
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

test('sending inlislite reminders waits 10 seconds per member number and skips delay for invalid phones', function () {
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
        Sleep::for(10)->seconds(),
    ]);
});

test('daily report at 15:30 wib sends today visits loans and registrations to admin bidang without delay and with idempotency', function () {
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
        "kunjungan_anggota_hari_ini\t20",
        "kunjungan_non_anggota_hari_ini\t65",
        "kunjungan_rombongan_hari_ini\t40",
        "jumlah_rombongan_hari_ini\t2",
        "peminjaman_hari_ini\t33",
        "peminjam_hari_ini\t19",
        "pendaftar_hari_ini\t7",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')
        ->once()
        ->withArgs(fn (array $cfg, string $cmd): bool => str_contains($cmd, 'memberguesses') && str_contains($cmd, "NULLIF(TRIM(NoAnggota), '')") && str_contains($cmd, 'groupguesses') && str_contains($cmd, 'collectionloanitems') && str_contains($cmd, 'members') && ! str_contains($cmd, "= ''"))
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

    // 1. Pukul 15:29 WIB -> tidak mengirim
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 15, 29, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(0);

    // 2. Pukul 15:30 WIB -> mengirim ke 2 penerima Admin Bidang tanpa jeda
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 15, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();

    Http::assertSentCount(2);
    Sleep::assertNeverSlept();
    Http::assertSent(fn (Request $request) => $request['phone'] === '6281234567890'
        && str_contains($request['message'], '30/12/2026')
        && str_contains($request['message'], '125 orang')
        && str_contains($request['message'], 'Anggota: 20 orang')
        && str_contains($request['message'], 'Non Anggota: 65 orang')
        && str_contains($request['message'], 'Rombongan: 40 orang (2 rombongan)')
        && str_contains($request['message'], '33 buku (19 peminjam)')
        && str_contains($request['message'], 'Anggota Baru INLISLite: 7 orang')
        && str_contains($request['message'], 'Akun Mitra SITEMO: 2 akun'));
    Http::assertSent(fn (Request $request) => $request['phone'] === '120363021234567890@g.us');

    // 3. Dipanggil lagi pukul 15:30 WIB pada tanggal yang sama -> idempoten (tidak kirim ganda)
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(2);

    // 4. Tercatat di gowa_notification_logs & tampil di dailyReportLogs tanpa mengganggu prop logs
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();
    expect(GowaNotificationLog::where('notification_type', GowaNotificationLog::TYPE_DAILY_REPORT)->count())->toBe(2);

    $this->flushSession();
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs', 0)
            ->has('dailyReportLogs', 2)
            ->where('dailyReportLogs.0.notification_type', GowaNotificationLog::TYPE_DAILY_REPORT)
            ->where('dailyReportLogs.0.type_label', 'Laporan Harian')
            ->where('dailyReportLogs.0.status', GowaNotificationLog::STATUS_SENT)
        );

    Carbon::setTestNow();
});

test('scheduled inlislite sync runs according to configured interval minutes (default 10 and custom 30)', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureInlislite();

    Perpustakaan::factory()->verified()->create([
        'npp' => '3308083E1019857',
        'nama' => 'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG',
        'jenis_perpustakaan' => 'umum',
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->times(6)->andReturn(
        ['ok' => true, 'exit_code' => 0, 'stdout' => "judul_buku\t1000\neksemplar_buku\t2000\n", 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => '', 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => "judul_buku\t1005\neksemplar_buku\t2010\n", 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => '', 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => "judul_buku\t1010\neksemplar_buku\t2020\n", 'stderr' => '', 'error' => null],
        ['ok' => true, 'exit_code' => 0, 'stdout' => '', 'stderr' => '', 'error' => null],
    );
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    // sync_enabled = false -> dilewati walau menit :00
    app(InlisliteSettingService::class)->update([
        'inlislite_sync_enabled' => false,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
    ]);
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();

    // Default interval 10 menit: menit :07 dilewati, menit :10 jalan
    app(InlisliteSettingService::class)->update([
        'inlislite_sync_enabled' => true,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
    ]);
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 7, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();

    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 10, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();
    expect(Perpustakaan::where('npp', '3308083E1019857')->firstOrFail()->jumlah_judul_buku)->toBe(1000);

    // Custom interval 30 menit: menit :15 dilewati, menit :00 & :30 jalan
    app(InlisliteSettingService::class)->update([
        'inlislite_sync_enabled' => true,
        'inlislite_sync_interval_minutes' => 30,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'readonly',
    ]);
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 15, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();

    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 0, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();
    expect(Perpustakaan::where('npp', '3308083E1019857')->firstOrFail()->jumlah_judul_buku)->toBe(1005);

    Carbon::setTestNow(Carbon::create(2026, 12, 30, 10, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:sync-library-data', ['--scheduled' => true])->assertSuccessful();
    expect(Perpustakaan::where('npp', '3308083E1019857')->firstOrFail()->jumlah_judul_buku)->toBe(1010);

    Carbon::setTestNow();
});

test('circulation loan and return notifications support preview item deduplication and scheduled command', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    configureInlislite();
    configureGowaForReminder();
    app(InlisliteSettingService::class)->update([
        'inlislite_sync_interval_minutes' => 10,
        'inlislite_loan_notif_enabled' => true,
        'inlislite_return_notif_enabled' => true,
    ]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    $eventDate = '2026-12-30';
    $dueDate = '2027-01-06';

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->andReturnUsing(function ($cfg, $cmd) use ($eventDate, $dueDate) {
        static $loanCall = 0;

        if (str_contains($cmd, 'ActualReturn IS NULL')) {
            $loanCall++;
            // First two calls: 1 borrowed item (ID 501); later call: adds second borrowed item (ID 502)
            $stdout = $loanCall <= 2
                ? "501\tMBR201\tSiti Rahma\t081234567890\tBumi Manusia\tBC501\t{$eventDate}\t{$dueDate}\n"
                : "501\tMBR201\tSiti Rahma\t081234567890\tBumi Manusia\tBC501\t{$eventDate}\t{$dueDate}\n502\tMBR201\tSiti Rahma\t081234567890\tFilosofi Teras\tBC502\t{$eventDate}\t{$dueDate}\n";

            return ['ok' => true, 'exit_code' => 0, 'stdout' => $stdout, 'stderr' => '', 'error' => null];
        }

        // Return query
        $stdout = "601\tMBR202\tDeni Pratama\t081398765432\tLaskar Pelangi\tBC601\t{$eventDate}\t2026-12-23\n";

        return ['ok' => true, 'exit_code' => 0, 'stdout' => $stdout, 'stderr' => '', 'error' => null];
    });
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);
    Sleep::fake();

    // Preview loan
    $this->actingAs($superadmin, 'sanctum')
        ->postJson(route('superadmin.inlislite.circulation.preview'), [
            'type' => 'loan',
            'date' => $eventDate,
        ])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('total_members', 1)
        ->assertJsonPath('total_books', 1);

    // Send first loan notification
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.circulation.send'), [
            'type' => 'loan',
            'date' => $eventDate,
        ])
        ->assertRedirect(route('superadmin.inlislite.edit'))
        ->assertSessionHas('success');

    expect(InlisliteReminderLog::where('notification_type', 'loan')->where('status', 'sent')->count())->toBe(1);

    // Second loan on same day at arbitrary minute (:13): automatically runs! Only new item 502 should be sent!
    // Plus return notification runs with 20s delay after the previous member send.
    Carbon::setTestNow(Carbon::create(2026, 12, 30, 14, 13, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();

    $loanLogs = InlisliteReminderLog::where('notification_type', 'loan')->orderBy('id')->get();
    expect($loanLogs)->toHaveCount(2);
    expect($loanLogs[1]->loan_item_ids)->toBe('502');
    expect($loanLogs[1]->books_count)->toBe(1);

    $returnLogs = InlisliteReminderLog::where('notification_type', 'return')->get();
    expect($returnLogs)->toHaveCount(1);
    expect($returnLogs[0]->member_no)->toBe('MBR202');

    // Enforce 20-second delay between different members
    Sleep::assertSequence([
        Sleep::for(20)->seconds(),
    ]);

    Http::assertSent(fn (Request $req) => $req['phone'] === '6281234567890'
        && str_contains($req['message'], 'Filosofi Teras')
        && ! str_contains($req['message'], 'Bumi Manusia'));
    Http::assertSent(fn (Request $req) => $req['phone'] === '6281398765432'
        && str_contains($req['message'], 'Laskar Pelangi'));

    // Re-running with no new items sends 0 additional messages (deduplication)
    Http::assertSentCount(3);
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(3);

    // Disabling both toggles skips scheduled run
    app(InlisliteSettingService::class)->update([
        'inlislite_loan_notif_enabled' => false,
        'inlislite_return_notif_enabled' => false,
    ]);
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(3);

    // History page exposes notification_type & separate Buku Terpinjam / Buku Kembali labels
    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('inlislite.inlislite_sync_interval_minutes', 10)
            ->has('logs', 3)
            ->where('logs.0.notification_type', 'return')
            ->where('logs.0.type_label', 'Buku Kembali')
            ->where('logs.1.notification_type', 'loan')
            ->where('logs.1.type_label', 'Buku Terpinjam')
        );

    Carbon::setTestNow();
});

test('scheduler heartbeat is recorded by schedule:run and exposed in inlislite settings page', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    app(InlisliteSettingService::class)->update([
        'inlislite_enabled' => false,
        'inlislite_send_time' => '07:30',
        'inlislite_days_before' => 1,
        'inlislite_ssh_port' => 22,
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_db_port' => 3306,
        'inlislite_sync_enabled' => false,
        'inlislite_daily_report_enabled' => false,
    ]);

    Cache::forget('scheduler:last_heartbeat_at');

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('schedulerStatus.active', false)
            ->where('schedulerStatus.last_heartbeat_at', '')
        );

    $this->artisan('schedule:run')->assertSuccessful();

    $heartbeat = Cache::get('scheduler:last_heartbeat_at');
    expect($heartbeat)->toBeString()->not->toBe('');

    $this->actingAs($superadmin, 'sanctum')
        ->get(route('superadmin.inlislite.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('schedulerStatus.active', true)
            ->where('schedulerStatus.last_heartbeat_at', $heartbeat)
        );
});

test('reminder message formatter resolves cheerful default template and all new variables', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 8, 15, 0, 'Asia/Jakarta'));

    $service = app(InlisliteReminderService::class);
    $message = $service->formatReminderMessage([
        'member_name' => 'Siti Aminah',
        'member_no' => 'MBR777',
        'loan_date_formatted' => '25/12/2026',
        'books' => [
            ['title' => 'Laskar Pelangi', 'barcode' => 'BC777', 'loan_date_formatted' => '25/12/2026'],
        ],
    ], '2027-01-01');

    expect($message)
        ->toContain('Selamat pagi')
        ->toContain('Siti Aminah')
        ->toContain('MBR777')
        ->toContain('besok')
        ->toContain('Jumat, 1 Januari 2027')
        ->toContain('Laskar Pelangi')
        ->toContain('Jl. Letnan Tukiyat')
        ->toContain('📚');

    app(InlisliteSettingService::class)->update([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '07:30',
        'inlislite_days_before' => 1,
        'inlislite_message_template' => '{salam_waktu}|{hari_jatuh_tempo}|{sisa_hari}|{alamat_perpustakaan}|{telepon_perpustakaan}|{email_perpustakaan}|{website}',
    ]);

    $custom = $service->formatReminderMessage([
        'member_name' => 'Budi',
        'member_no' => 'MBR123',
        'loan_date_formatted' => '25/12/2026',
        'books' => [['title' => 'Bumi', 'barcode' => 'BC1', 'loan_date_formatted' => '25/12/2026']],
    ], '2027-01-01');

    expect($custom)
        ->toContain('Selamat pagi|Jumat, 1 Januari 2027|besok|')
        ->toContain('(0293) 788240')
        ->toContain('dispuspa@magelangkab.go.id');

    Carbon::setTestNow();
});

test('failed notifications are attempted only once across circulation, h-1 reminders, and daily report to protect whatsapp account', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureInlislite();
    configureGowaForReminder();
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081234567890',
    ]);
    app(InlisliteSettingService::class)->update([
        'inlislite_loan_notif_enabled' => true,
        'inlislite_return_notif_enabled' => true,
        'inlislite_daily_report_enabled' => true,
        'inlislite_daily_report_time' => '15:30',
    ]);

    Sleep::fake();
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 10, 0, 0, 'Asia/Jakarta'));

    $loanTsv = implode("\n", [
        "701\tMBR_FAIL1\tAndi Gagal\t085700000001\tBuku A\tBC701\t2026-12-31\t2027-01-07",
        "702\tMBR_FAIL2\tBudi Server\t085700000002\tBuku B\tBC702\t2026-12-31\t2027-01-07",
        "703\tMBR_EMPTY\tCitra Kosong\t\tBuku C\tBC703\t2026-12-31\t2027-01-07",
    ]);
    $returnTsv = "704\tMBR_FAIL1\tAndi Gagal\t085700000001\tBuku A\tBC701\t2026-12-31\t2026-12-20\n";
    $dueTsv = "801\tMBR_DUE1\tDina Tempo\t085700000003\tBuku D\tBC801\t2027-01-01\t2026-12-24\n";
    $dailyTsv = implode("\n", [
        "kunjungan_anggota_hari_ini\t10",
        "kunjungan_non_anggota_hari_ini\t5",
        "kunjungan_rombongan_hari_ini\t0",
        "jumlah_rombongan_hari_ini\t0",
        "peminjaman_hari_ini\t4",
        "peminjam_hari_ini\t2",
        "pendaftar_hari_ini\t1",
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->andReturnUsing(function (array $cfg, string $cmd) use ($loanTsv, $returnTsv, $dueTsv, $dailyTsv): array {
        if (str_contains($cmd, 'ActualReturn IS NOT NULL')) {
            return ['ok' => true, 'exit_code' => 0, 'stdout' => $returnTsv, 'stderr' => '', 'error' => null];
        }
        if (str_contains($cmd, 'ActualReturn IS NULL') && str_contains($cmd, 'DATE(cli.LoanDate)')) {
            return ['ok' => true, 'exit_code' => 0, 'stdout' => $loanTsv, 'stderr' => '', 'error' => null];
        }
        if (str_contains($cmd, '2027-01-01')) {
            return ['ok' => true, 'exit_code' => 0, 'stdout' => $dueTsv, 'stderr' => '', 'error' => null];
        }

        return ['ok' => true, 'exit_code' => 0, 'stdout' => $dailyTsv, 'stderr' => '', 'error' => null];
    });
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::sequence()
            ->push(['message' => 'recipient is not on WhatsApp: 6285700000001'], 400) // loan MBR_FAIL1
            ->push(['message' => 'Internal error'], 500) // loan MBR_FAIL2
            ->push(['message' => 'recipient is not on WhatsApp: 6285700000003'], 400) // H-1 MBR_DUE1
            ->push(['message' => 'Gateway down'], 500), // daily report
    ]);

    // 1. Run circulation first time: only MBR_FAIL1 & MBR_FAIL2 call GOWA (2 calls); MBR_EMPTY fails without HTTP.
    //    Return for MBR_FAIL1 is skipped automatically because MBR_FAIL1 just got flagged not_on_whatsapp!
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(2);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_LOAN)->where('status', 'failed')->count())->toBe(3);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_RETURN)->where('status', 'failed')->count())->toBe(1);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_RETURN)->value('error_message'))
        ->toContain('dilewati otomatis');

    // 2. Run circulation second time 1 minute later -> 0 new HTTP calls & 0 duplicate logs
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 10, 1, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(2);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_LOAN)->count())->toBe(3);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_RETURN)->count())->toBe(1);

    // 3. Reminder H-1 fails once -> second non-force run sends 0 new HTTP calls
    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => '2027-01-01'])
        ->assertRedirect(route('superadmin.inlislite.edit'));
    Http::assertSentCount(3);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_DUE_REMINDER)->where('status', 'failed')->count())->toBe(1);

    $this->actingAs($superadmin, 'sanctum')
        ->post(route('superadmin.inlislite.send'), ['due_date' => '2027-01-01'])
        ->assertRedirect(route('superadmin.inlislite.edit'));
    Http::assertSentCount(3);
    expect(InlisliteReminderLog::where('notification_type', InlisliteReminderLog::TYPE_DUE_REMINDER)->count())->toBe(1);

    // Preview reports already_failed = true so UI never shows it as "Belum Dikirim"
    $this->actingAs($superadmin, 'sanctum')
        ->postJson(route('superadmin.inlislite.preview'), ['due_date' => '2027-01-01'])
        ->assertOk()
        ->assertJsonPath('items.0.already_failed', true)
        ->assertJsonPath('items.0.already_attempted', true)
        ->assertJsonPath('items.0.known_not_on_whatsapp', true);

    // 4. Daily report fails once -> second scheduled/non-force run on same day skips calling GOWA
    Carbon::setTestNow(Carbon::create(2026, 12, 31, 15, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertFailed();
    Http::assertSentCount(4);

    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(4);

    // Confirm known not_on_whatsapp record exists for MBR_FAIL1
    expect(InlisliteInvalidWhatsappMember::where('member_no', 'MBR_FAIL1')->where('status', InlisliteInvalidWhatsappMember::STATUS_PENDING)->exists())->toBeTrue();

    Carbon::setTestNow();
});
