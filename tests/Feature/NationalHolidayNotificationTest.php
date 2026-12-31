<?php

use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\User;
use App\Services\EnvFileService;
use App\Services\GowaSettingService;
use App\Services\IndonesianHolidayService;
use App\Services\InlisliteSettingService;
use App\Services\InlisliteSshClient;
use App\Services\SecurityNotificationSettingService;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function (): void {
    $this->tempEnvPath = tempnam(sys_get_temp_dir(), 'sitemo_holiday_env_');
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
    Carbon::setTestNow();
    if (isset($this->tempEnvPath) && is_file($this->tempEnvPath)) {
        @unlink($this->tempEnvPath);
    }
});

function configureHolidayTestServices(array $inlisliteOverrides = []): void
{
    app(GowaSettingService::class)->update([
        'gowa_enabled' => true,
        'gowa_base_url' => 'http://gowa.internal:3000',
        'gowa_admin_bidang_phones' => '081111111111',
    ]);

    app(InlisliteSettingService::class)->update(array_merge([
        'inlislite_enabled' => true,
        'inlislite_send_time' => '07:30',
        'inlislite_days_before' => 1,
        'inlislite_ssh_host' => '10.0.0.10',
        'inlislite_ssh_port' => 22,
        'inlislite_ssh_username' => 'inlislite',
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_ssh_password' => 'secret',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => 3306,
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'reader',
        'inlislite_db_password' => 'dbpass',
        'inlislite_loan_notif_enabled' => true,
        'inlislite_return_notif_enabled' => true,
        'inlislite_daily_report_enabled' => true,
        'inlislite_daily_report_time' => '15:30',
        'inlislite_skip_holidays' => true,
        'inlislite_custom_holidays' => '2027-01-02 | Cuti Bersama Tahun Baru',
    ], $inlisliteOverrides));

    app(SecurityNotificationSettingService::class)->update([
        'security_notif_enabled' => true,
        'security_notif_recipients' => '081299990000',
        'security_notif_login_enabled' => true,
        'security_notif_login_scope' => 'all',
        'security_notif_bot_enabled' => true,
        'security_notif_foreign_ip_enabled' => true,
        'security_notif_foreign_ip_mode' => 'foreign_country',
        'security_notif_allowed_countries' => 'ID',
        'security_notif_foreign_ip_scope' => 'sensitive',
        'security_notif_cooldown_minutes' => 15,
    ]);
}

test('indonesian holiday service detects fixed, movable, and custom holidays', function () {
    configureHolidayTestServices();
    $holidays = app(IndonesianHolidayService::class);

    expect($holidays->isHoliday(Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Jakarta')))->toBeTrue();
    expect($holidays->getHolidayName(Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Jakarta')))->toBe('Tahun Baru Masehi');
    expect($holidays->getHolidayName(Carbon::create(2027, 3, 10, 8, 0, 0, 'Asia/Jakarta')))->toBe('Hari Raya Idulfitri 1448 H');
    expect($holidays->getHolidayName(Carbon::create(2027, 1, 2, 8, 0, 0, 'Asia/Jakarta')))->toBe('Cuti Bersama Tahun Baru');
    expect($holidays->isHoliday(Carbon::create(2027, 1, 4, 8, 0, 0, 'Asia/Jakarta')))->toBeFalse();
});

test('all scheduled inlislite reminders pause on national holidays while security notifications stay active', function () {
    $this->seed([WilayahSeeder::class, RolePermissionSeeder::class]);
    $superadmin = User::where('email', 'superadmin@sitemo.test')->firstOrFail();

    configureHolidayTestServices();
    Sleep::fake();

    InlisliteInvalidWhatsappMember::create([
        'member_no' => 'MBR777',
        'member_name' => 'Rina Astuti',
        'phone' => '6285786326451',
        'failure_type' => InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP,
        'reason' => 'Nomor tidak ada di Whatsapp',
        'failure_count' => 1,
        'status' => InlisliteInvalidWhatsappMember::STATUS_PENDING,
        'last_failed_at' => now(),
    ]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldNotReceive('execute');
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    // 1. Pada Tahun Baru 2027-01-01 (Libur Nasional), semua pengiriman terjadwal INLISLite dilewati (0 WA)
    Carbon::setTestNow(Carbon::create(2027, 1, 1, 7, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-reminders', ['--scheduled' => true])->assertSuccessful();
    $this->artisan('inlislite:send-circulation-notifications', ['--scheduled' => true])->assertSuccessful();

    Carbon::setTestNow(Carbon::create(2027, 1, 1, 8, 0, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:notify-invalid-whatsapp', ['--scheduled' => true])->assertSuccessful();

    Carbon::setTestNow(Carbon::create(2027, 1, 1, 15, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-daily-report', ['--scheduled' => true])->assertSuccessful();

    Http::assertSentCount(0);

    // 2. Pada tanggal custom cuti bersama 2027-01-02 juga dilewati (0 WA)
    Carbon::setTestNow(Carbon::create(2027, 1, 2, 7, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-reminders', ['--scheduled' => true])->assertSuccessful();
    Http::assertSentCount(0);

    // 3. Namun pada Hari Libur Nasional yang sama (2027-01-01), Notifikasi Keamanan Superadmin TETAP AKTIF!
    Carbon::setTestNow(Carbon::create(2027, 1, 1, 9, 0, 0, 'Asia/Jakarta'));

    // a) Akses IP luar
    $this->withHeaders([
        'CF-Connecting-IP' => '45.33.32.156',
        'CF-IPCountry' => 'US',
        'User-Agent' => 'Mozilla/5.0',
    ])->get('/login')->assertOk();

    // b) Login akun
    $this->withHeaders([
        'CF-Connecting-IP' => '103.123.45.10',
        'CF-IPCountry' => 'ID',
        'User-Agent' => 'Mozilla/5.0',
    ])->post('/login', [
        'email' => $superadmin->email,
        'password' => 'password',
    ]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990000' && str_contains($r['message'], 'Akses IP Luar'));
    Http::assertSent(fn (Request $r) => $r['phone'] === '6281299990000' && str_contains($r['message'], 'Notif Keamanan: Login Akun'));
});

test('scheduled reminders resume on national holidays when skip holidays toggle is disabled', function () {
    configureHolidayTestServices(['inlislite_skip_holidays' => false]);

    $mockSsh = Mockery::mock(InlisliteSshClient::class);
    $mockSsh->shouldReceive('execute')->once()->andReturn([
        'ok' => true,
        'exit_code' => 0,
        'stdout' => "201\tMBR010\tDewi Lestari\t085511223344\tSupernova\tBC010\t2027-01-02\t2026-12-26\n",
        'stderr' => '',
        'error' => null,
    ]);
    $this->app->instance(InlisliteSshClient::class, $mockSsh);

    Http::fake([
        'http://gowa.internal:3000/send/message' => Http::response(['code' => 'SUCCESS'], 200),
    ]);

    Carbon::setTestNow(Carbon::create(2027, 1, 1, 7, 30, 0, 'Asia/Jakarta'));
    $this->artisan('inlislite:send-reminders', ['--scheduled' => true])->assertSuccessful();

    Http::assertSentCount(1);
});
