<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InlisliteSettingService
{
    public function __construct(private readonly EnvFileService $envFile) {}

    public const CACHE_KEY = 'inlislite:settings';

    public const DEFAULT_TEMPLATE = <<<'TEXT'
*[Pengingat Pengembalian Buku — {nama_instansi}]*

Halo *{nama_anggota}* (No. Anggota: {nomor_anggota}),

Mengingatkan bahwa besok (*{tanggal_jatuh_tempo}*) adalah batas waktu pengembalian *{jumlah_buku} buku* yang Anda pinjam:

{daftar_buku}

Mohon mengembalikan atau memperpanjang buku tepat waktu untuk menghindari keterlambatan/denda. Terima kasih.
TEXT;

    public const DEFAULT_DAILY_REPORT_TEMPLATE = <<<'TEXT'
*[Laporan Harian — {nama_instansi}]*
Tanggal: {tanggal}

1. *Kunjungan Hari Ini:* {kunjungan_hari_ini} orang
   - Perorangan: {kunjungan_perorangan_hari_ini} orang
   - Rombongan: {kunjungan_rombongan_hari_ini} orang ({jumlah_rombongan_hari_ini} rombongan)
2. *Peminjaman Hari Ini:* {peminjaman_hari_ini} buku ({peminjam_hari_ini} peminjam)
3. *Jumlah Pendaftar Hari Ini:*
   - Anggota Baru INLISLite: {pendaftar_hari_ini} orang
   - Akun Mitra SITEMO: {pendaftar_mitra_hari_ini} akun

_Dikirim otomatis pukul {jam_laporan} WIB melalui SITEMO NPP._
TEXT;

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'inlislite_enabled' => '0',
        'inlislite_send_time' => '08:00',
        'inlislite_days_before' => '1',
        'inlislite_ssh_host' => '',
        'inlislite_ssh_port' => '22',
        'inlislite_ssh_username' => '',
        'inlislite_ssh_auth_type' => 'password',
        'inlislite_ssh_password' => '',
        'inlislite_ssh_private_key' => '',
        'inlislite_ssh_passphrase' => '',
        'inlislite_db_host' => '127.0.0.1',
        'inlislite_db_port' => '3306',
        'inlislite_db_database' => 'inlislite_v3',
        'inlislite_db_username' => 'root',
        'inlislite_db_password' => '',
        'inlislite_mysql_binary' => 'mysql',
        'inlislite_message_template' => self::DEFAULT_TEMPLATE,
        'inlislite_sync_enabled' => '0',
        'inlislite_target_perpustakaan_id' => '',
        'inlislite_sync_months' => '12',
        'inlislite_last_synced_at' => '',
        'inlislite_last_sync_summary' => '',
        'inlislite_daily_report_enabled' => '1',
        'inlislite_daily_report_time' => '16:00',
        'inlislite_daily_report_template' => self::DEFAULT_DAILY_REPORT_TEMPLATE,
        'inlislite_daily_report_last_sent_date' => '',
        'inlislite_daily_report_last_sent_at' => '',
    ];

    /**
     * @var list<string>
     */
    private const ENCRYPTED_KEYS = [
        'inlislite_ssh_password',
        'inlislite_ssh_private_key',
        'inlislite_ssh_passphrase',
        'inlislite_db_password',
    ];

    /**
     * @return array<string, string>
     */
    public function raw(): array
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return self::DEFAULTS;
            }

            /** @var array<string, string> $cached */
            $cached = Cache::remember(
                self::CACHE_KEY,
                now()->addHours(12),
                function (): array {
                    $keys = array_keys(self::DEFAULTS);
                    $stored = SiteSetting::query()
                        ->whereIn('key', $keys)
                        ->pluck('value', 'key')
                        ->all();

                    $result = self::DEFAULTS;

                    foreach ($keys as $key) {
                        if (array_key_exists($key, $stored) && $stored[$key] !== null) {
                            $result[$key] = (string) $stored[$key];
                        }
                    }

                    return $result;
                },
            );

            return $cached;
        } catch (Throwable) {
            return self::DEFAULTS;
        }
    }

    /**
     * @return array{
     *     enabled: bool,
     *     send_time: string,
     *     days_before: int,
     *     ssh_host: string,
     *     ssh_port: int,
     *     ssh_username: string,
     *     ssh_auth_type: string,
     *     ssh_password: string,
     *     ssh_private_key: string,
     *     ssh_passphrase: string,
     *     db_host: string,
     *     db_port: int,
     *     db_database: string,
     *     db_username: string,
     *     db_password: string,
     *     mysql_binary: string,
     *     message_template: string,
     *     is_configured: bool,
     *     sync_enabled: bool,
     *     target_perpustakaan_id: int|null,
     *     sync_months: int,
     *     last_synced_at: string,
     *     last_sync_summary: array<string, mixed>|null
     * }
     */
    public function config(): array
    {
        $raw = $this->raw();

        $daysBefore = (int) ($raw['inlislite_days_before'] ?? 1);
        $daysBefore = max(1, min(7, $daysBefore));

        $sshPort = (int) ($raw['inlislite_ssh_port'] ?? 22);
        $sshPort = max(1, min(65535, $sshPort));

        $dbPort = (int) ($raw['inlislite_db_port'] ?? 3306);
        $dbPort = max(1, min(65535, $dbPort));

        $authType = ($raw['inlislite_ssh_auth_type'] ?? 'password') === 'key' ? 'key' : 'password';
        $envSshHost = trim($this->envFile->get('INLISLITE_SSH_HOST', (string) config('services.inlislite.ssh_host', '')));
        $rawDbSshHost = (string) ($raw['inlislite_ssh_host'] ?? '');
        $dbSshHost = '';
        if ($rawDbSshHost !== '') {
            $decryptedHost = $this->decryptValue($rawDbSshHost);
            $dbSshHost = trim($decryptedHost !== '' ? $decryptedHost : $rawDbSshHost);
        }
        $sshHost = $envSshHost !== '' ? $envSshHost : $dbSshHost;
        $sshUsername = trim((string) ($raw['inlislite_ssh_username'] ?? ''));
        $sshPassword = $this->decryptValue((string) ($raw['inlislite_ssh_password'] ?? ''));
        $sshPrivateKey = $this->decryptValue((string) ($raw['inlislite_ssh_private_key'] ?? ''));
        $sshPassphrase = $this->decryptValue((string) ($raw['inlislite_ssh_passphrase'] ?? ''));

        $dbHost = trim((string) ($raw['inlislite_db_host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $dbDatabase = trim((string) ($raw['inlislite_db_database'] ?? 'inlislite_v3'));
        $dbUsername = trim((string) ($raw['inlislite_db_username'] ?? 'root'));
        $dbPassword = $this->decryptValue((string) ($raw['inlislite_db_password'] ?? ''));
        $mysqlBinary = trim((string) ($raw['inlislite_mysql_binary'] ?? 'mysql')) ?: 'mysql';

        $sendTime = trim((string) ($raw['inlislite_send_time'] ?? '08:00'));
        if (preg_match('/^\d{2}:\d{2}$/', $sendTime) !== 1) {
            $sendTime = '08:00';
        }

        $template = trim((string) ($raw['inlislite_message_template'] ?? ''));
        if ($template === '') {
            $template = self::DEFAULT_TEMPLATE;
        }

        $hasSshAuth = $authType === 'key' ? $sshPrivateKey !== '' : $sshPassword !== '';
        $isConfigured = $sshHost !== '' && $sshUsername !== '' && $hasSshAuth && $dbDatabase !== '' && $dbUsername !== '';

        $targetIdRaw = trim((string) ($raw['inlislite_target_perpustakaan_id'] ?? ''));
        $targetPerpustakaanId = $targetIdRaw !== '' && ctype_digit($targetIdRaw) ? (int) $targetIdRaw : null;

        $syncMonths = max(1, min(24, (int) ($raw['inlislite_sync_months'] ?? 12)));
        $summaryRaw = trim((string) ($raw['inlislite_last_sync_summary'] ?? ''));
        $lastSyncSummary = null;
        if ($summaryRaw !== '') {
            $decoded = json_decode($summaryRaw, true);
            if (is_array($decoded)) {
                $lastSyncSummary = $decoded;
            }
        }

        $dailyReportTime = trim((string) ($raw['inlislite_daily_report_time'] ?? '16:00'));
        if (preg_match('/^\d{2}:\d{2}$/', $dailyReportTime) !== 1) {
            $dailyReportTime = '16:00';
        }

        $dailyReportTemplate = trim((string) ($raw['inlislite_daily_report_template'] ?? ''));
        if ($dailyReportTemplate === '') {
            $dailyReportTemplate = self::DEFAULT_DAILY_REPORT_TEMPLATE;
        }

        return [
            'enabled' => ($raw['inlislite_enabled'] ?? '0') === '1',
            'send_time' => $sendTime,
            'days_before' => $daysBefore,
            'ssh_host' => $sshHost,
            'ssh_port' => $sshPort,
            'ssh_username' => $sshUsername,
            'ssh_auth_type' => $authType,
            'ssh_password' => $sshPassword,
            'ssh_private_key' => $sshPrivateKey,
            'ssh_passphrase' => $sshPassphrase,
            'db_host' => $dbHost,
            'db_port' => $dbPort,
            'db_database' => $dbDatabase,
            'db_username' => $dbUsername,
            'db_password' => $dbPassword,
            'mysql_binary' => $mysqlBinary,
            'message_template' => $template,
            'is_configured' => $isConfigured,
            'sync_enabled' => ($raw['inlislite_sync_enabled'] ?? '0') === '1',
            'target_perpustakaan_id' => $targetPerpustakaanId,
            'sync_months' => $syncMonths,
            'last_synced_at' => trim((string) ($raw['inlislite_last_synced_at'] ?? '')),
            'last_sync_summary' => $lastSyncSummary,
            'daily_report_enabled' => ($raw['inlislite_daily_report_enabled'] ?? '1') === '1',
            'daily_report_time' => $dailyReportTime,
            'daily_report_template' => $dailyReportTemplate,
            'daily_report_last_sent_date' => trim((string) ($raw['inlislite_daily_report_last_sent_date'] ?? '')),
            'daily_report_last_sent_at' => trim((string) ($raw['inlislite_daily_report_last_sent_at'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forFrontend(): array
    {
        $config = $this->config();
        $envSshHost = trim($this->envFile->get('INLISLITE_SSH_HOST', (string) config('services.inlislite.ssh_host', '')));

        return [
            'inlislite_enabled' => $config['enabled'],
            'inlislite_send_time' => $config['send_time'],
            'inlislite_days_before' => $config['days_before'],
            'inlislite_ssh_port' => $config['ssh_port'],
            'inlislite_ssh_username' => $config['ssh_username'],
            'inlislite_ssh_auth_type' => $config['ssh_auth_type'],
            'inlislite_db_host' => $config['db_host'],
            'inlislite_db_port' => $config['db_port'],
            'inlislite_db_database' => $config['db_database'],
            'inlislite_db_username' => $config['db_username'],
            'inlislite_mysql_binary' => $config['mysql_binary'],
            'inlislite_message_template' => $config['message_template'],
            'inlislite_sync_enabled' => $config['sync_enabled'],
            'inlislite_target_perpustakaan_id' => $config['target_perpustakaan_id'],
            'inlislite_sync_months' => $config['sync_months'],
            'last_synced_at' => $config['last_synced_at'],
            'last_sync_summary' => $config['last_sync_summary'],
            'has_ssh_host' => $config['ssh_host'] !== '',
            'ssh_host_in_env' => $envSshHost !== '',
            'has_ssh_password' => $config['ssh_password'] !== '',
            'has_ssh_private_key' => $config['ssh_private_key'] !== '',
            'has_ssh_passphrase' => $config['ssh_passphrase'] !== '',
            'has_db_password' => $config['db_password'] !== '',
            'is_configured' => $config['is_configured'],
            'default_template' => self::DEFAULT_TEMPLATE,
            'inlislite_daily_report_enabled' => $config['daily_report_enabled'],
            'inlislite_daily_report_time' => $config['daily_report_time'],
            'inlislite_daily_report_template' => $config['daily_report_template'],
            'daily_report_last_sent_date' => $config['daily_report_last_sent_date'],
            'daily_report_last_sent_at' => $config['daily_report_last_sent_at'],
            'default_daily_report_template' => self::DEFAULT_DAILY_REPORT_TEMPLATE,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $enabled = filter_var($data['inlislite_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $daysBefore = max(1, min(7, (int) ($data['inlislite_days_before'] ?? 1)));
        $sshPort = max(1, min(65535, (int) ($data['inlislite_ssh_port'] ?? 22)));
        $dbPort = max(1, min(65535, (int) ($data['inlislite_db_port'] ?? 3306)));
        $authType = ($data['inlislite_ssh_auth_type'] ?? 'password') === 'key' ? 'key' : 'password';

        $values = [
            'inlislite_enabled' => $enabled ? '1' : '0',
            'inlislite_send_time' => trim((string) ($data['inlislite_send_time'] ?? '08:00')) ?: '08:00',
            'inlislite_days_before' => (string) $daysBefore,
            'inlislite_ssh_port' => (string) $sshPort,
            'inlislite_ssh_username' => trim((string) ($data['inlislite_ssh_username'] ?? '')),
            'inlislite_ssh_auth_type' => $authType,
            'inlislite_db_host' => trim((string) ($data['inlislite_db_host'] ?? '127.0.0.1')) ?: '127.0.0.1',
            'inlislite_db_port' => (string) $dbPort,
            'inlislite_db_database' => trim((string) ($data['inlislite_db_database'] ?? 'inlislite_v3')),
            'inlislite_db_username' => trim((string) ($data['inlislite_db_username'] ?? 'root')),
            'inlislite_mysql_binary' => trim((string) ($data['inlislite_mysql_binary'] ?? 'mysql')) ?: 'mysql',
            'inlislite_message_template' => trim((string) ($data['inlislite_message_template'] ?? '')) ?: self::DEFAULT_TEMPLATE,
        ];

        $newSshHost = trim((string) ($data['inlislite_ssh_host'] ?? ''));
        if ($newSshHost !== '') {
            if ($this->envFile->set('INLISLITE_SSH_HOST', $newSshHost)) {
                config()->set('services.inlislite.ssh_host', $newSshHost);
                $values['inlislite_ssh_host'] = '';
            } else {
                $values['inlislite_ssh_host'] = Crypt::encryptString($newSshHost);
            }
        }

        if (array_key_exists('inlislite_sync_enabled', $data)) {
            $values['inlislite_sync_enabled'] = filter_var($data['inlislite_sync_enabled'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_target_perpustakaan_id', $data)) {
            $targetId = filter_var($data['inlislite_target_perpustakaan_id'], FILTER_VALIDATE_INT);
            $values['inlislite_target_perpustakaan_id'] = $targetId ? (string) $targetId : '';
        }

        if (array_key_exists('inlislite_sync_months', $data)) {
            $values['inlislite_sync_months'] = (string) max(1, min(24, (int) ($data['inlislite_sync_months'] ?? 12)));
        }

        if (array_key_exists('inlislite_daily_report_enabled', $data)) {
            $values['inlislite_daily_report_enabled'] = filter_var($data['inlislite_daily_report_enabled'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_daily_report_time', $data)) {
            $reportTime = trim((string) ($data['inlislite_daily_report_time'] ?? '16:00'));
            $values['inlislite_daily_report_time'] = preg_match('/^\d{2}:\d{2}$/', $reportTime) === 1 ? $reportTime : '16:00';
        }

        if (array_key_exists('inlislite_daily_report_template', $data)) {
            $values['inlislite_daily_report_template'] = trim((string) ($data['inlislite_daily_report_template'] ?? '')) ?: self::DEFAULT_DAILY_REPORT_TEMPLATE;
        }

        $clearMap = [
            'inlislite_ssh_password' => 'clear_ssh_password',
            'inlislite_ssh_private_key' => 'clear_ssh_private_key',
            'inlislite_ssh_passphrase' => 'clear_ssh_passphrase',
            'inlislite_db_password' => 'clear_db_password',
        ];

        foreach (self::ENCRYPTED_KEYS as $key) {
            $clearFlag = filter_var($data[$clearMap[$key]] ?? false, FILTER_VALIDATE_BOOLEAN);
            $newValue = (string) ($data[$key] ?? '');

            if ($clearFlag) {
                $values[$key] = '';
            } elseif ($newValue !== '') {
                $values[$key] = Crypt::encryptString($newValue);
            }
        }

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $this->forget();
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function saveSyncSnapshot(array $summary): void
    {
        $values = [
            'inlislite_last_synced_at' => now('Asia/Jakarta')->format('d M Y H:i:s'),
            'inlislite_last_sync_summary' => json_encode($summary, JSON_UNESCAPED_UNICODE) ?: '{}',
        ];

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $this->forget();
    }

    public function markDailyReportSent(string $dateStr): void
    {
        $values = [
            'inlislite_daily_report_last_sent_date' => $dateStr,
            'inlislite_daily_report_last_sent_at' => now('Asia/Jakarta')->format('d M Y H:i:s'),
        ];

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $this->forget();
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function decryptValue(string $encrypted): string
    {
        if ($encrypted === '') {
            return '';
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return '';
        }
    }
}
