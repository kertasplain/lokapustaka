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

    /**
     * @var list<int>
     */
    public const ALLOWED_SYNC_INTERVALS = [5, 10, 15, 30, 60];

    public const DEFAULT_LOAN_TEMPLATE = <<<'TEXT'
📖 *Notifikasi Buku Terpinjam — {nama_instansi}*

{salam_waktu}, *{nama_anggota}*! 👋
_(No. Anggota: {nomor_anggota})_

Terima kasih telah meminjam buku di perpustakaan kami pada *{hari_transaksi}*! 😊 Berikut rincian *{jumlah_buku} buku terpinjam*:

{daftar_buku}

📅 Batas waktu pengembalian: *{tanggal_jatuh_tempo}*

Selamat membaca dan semoga bermanfaat! ✨
Salam Literasi! 🌟
*Bidang Perpustakaan — {nama_instansi}*
📍 {alamat_perpustakaan}

_Simpan pesan ini sebagai bukti pengingat peminjaman Anda. 🙏_
TEXT;

    public const DEFAULT_RETURN_TEMPLATE = <<<'TEXT'
✅ *Notifikasi Buku Kembali — {nama_instansi}*

{salam_waktu}, *{nama_anggota}*! 👋
_(No. Anggota: {nomor_anggota})_

Terima kasih telah mengembalikan buku pada *{hari_transaksi}*! 🙌 Berikut rincian *{jumlah_buku} buku kembali* yang telah kami terima:

{daftar_buku}

Kami tunggu kunjungan Anda berikutnya untuk menjelajahi koleksi menarik lainnya! 📚✨
Salam Literasi! 🌟
*Bidang Perpustakaan — {nama_instansi}*
📍 {alamat_perpustakaan}

_Terima kasih telah menjaga koleksi perpustakaan dengan baik! 🙏_
TEXT;

    public const DEFAULT_TEMPLATE = <<<'TEXT'
📚 *Pengingat Pengembalian Buku — {nama_instansi}*

{salam_waktu}, *{nama_anggota}*! 👋
_(No. Anggota: {nomor_anggota})_

Semoga hari Anda menyenangkan! 😊 Kami ingin mengingatkan dengan ramah bahwa *{sisa_hari}* (*{hari_jatuh_tempo}*) adalah batas waktu pengembalian *{jumlah_buku} buku* yang sedang Anda pinjam:

{daftar_buku}

Yuk, kembalikan atau perpanjang bukunya tepat waktu agar bisa terus menikmati koleksi favorit tanpa kendala penangguhan peminjaman! ✨📖

Terima kasih sudah gemar membaca bersama kami! 🙌
Salam Literasi! 🌟
*Bidang Perpustakaan — {nama_instansi}*
📍 {alamat_perpustakaan}

_Mohon abaikan pesan ini apabila buku sudah dikembalikan ya. Terima kasih! 🙏_
TEXT;

    public const DEFAULT_DAILY_REPORT_TEMPLATE = <<<'TEXT'
*[Laporan Harian — {nama_instansi}]*
Tanggal: {tanggal}

1. *Kunjungan Hari Ini:* {kunjungan_hari_ini} orang
   - Anggota: {kunjungan_anggota_hari_ini} orang
   - Non Anggota: {kunjungan_non_anggota_hari_ini} orang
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
        'inlislite_send_time' => '07:30',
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
        'inlislite_sync_interval_minutes' => '10',
        'inlislite_target_perpustakaan_id' => '',
        'inlislite_sync_months' => '12',
        'inlislite_last_synced_at' => '',
        'inlislite_last_sync_summary' => '',
        'inlislite_loan_notif_enabled' => '1',
        'inlislite_loan_notif_template' => self::DEFAULT_LOAN_TEMPLATE,
        'inlislite_return_notif_enabled' => '1',
        'inlislite_return_notif_template' => self::DEFAULT_RETURN_TEMPLATE,
        'inlislite_daily_report_enabled' => '1',
        'inlislite_daily_report_time' => '15:30',
        'inlislite_daily_report_template' => self::DEFAULT_DAILY_REPORT_TEMPLATE,
        'inlislite_daily_report_last_sent_date' => '',
        'inlislite_skip_holidays' => '1',
        'inlislite_custom_holidays' => '',
        'inlislite_daily_report_last_sent_at' => '',
    ];

    /**
     * @var array<string, array{env: string, config: string}>
     */
    private const ENV_CONNECTION_KEYS = [
        'inlislite_ssh_host' => ['env' => 'INLISLITE_SSH_HOST', 'config' => 'ssh_host'],
        'inlislite_ssh_port' => ['env' => 'INLISLITE_SSH_PORT', 'config' => 'ssh_port'],
        'inlislite_ssh_username' => ['env' => 'INLISLITE_SSH_USERNAME', 'config' => 'ssh_username'],
        'inlislite_ssh_auth_type' => ['env' => 'INLISLITE_SSH_AUTH_TYPE', 'config' => 'ssh_auth_type'],
        'inlislite_ssh_password' => ['env' => 'INLISLITE_SSH_PASSWORD', 'config' => 'ssh_password'],
        'inlislite_ssh_private_key' => ['env' => 'INLISLITE_SSH_PRIVATE_KEY', 'config' => 'ssh_private_key'],
        'inlislite_ssh_passphrase' => ['env' => 'INLISLITE_SSH_PASSPHRASE', 'config' => 'ssh_passphrase'],
        'inlislite_db_host' => ['env' => 'INLISLITE_DB_HOST', 'config' => 'db_host'],
        'inlislite_db_port' => ['env' => 'INLISLITE_DB_PORT', 'config' => 'db_port'],
        'inlislite_db_database' => ['env' => 'INLISLITE_DB_DATABASE', 'config' => 'db_database'],
        'inlislite_db_username' => ['env' => 'INLISLITE_DB_USERNAME', 'config' => 'db_username'],
        'inlislite_db_password' => ['env' => 'INLISLITE_DB_PASSWORD', 'config' => 'db_password'],
        'inlislite_mysql_binary' => ['env' => 'INLISLITE_MYSQL_BINARY', 'config' => 'mysql_binary'],
    ];

    /**
     * @var array<string, string>
     */
    private const SECRET_CLEAR_MAP = [
        'inlislite_ssh_password' => 'clear_ssh_password',
        'inlislite_ssh_private_key' => 'clear_ssh_private_key',
        'inlislite_ssh_passphrase' => 'clear_ssh_passphrase',
        'inlislite_db_password' => 'clear_db_password',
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

        $envSshHost = trim($this->envFile->get('INLISLITE_SSH_HOST', (string) config('services.inlislite.ssh_host', '')));
        $envSshPort = trim($this->envFile->get('INLISLITE_SSH_PORT', (string) config('services.inlislite.ssh_port', '')));
        $envSshUsername = trim($this->envFile->get('INLISLITE_SSH_USERNAME', (string) config('services.inlislite.ssh_username', '')));
        $envSshAuthType = trim($this->envFile->get('INLISLITE_SSH_AUTH_TYPE', (string) config('services.inlislite.ssh_auth_type', '')));
        $envSshPassword = $this->envFile->get('INLISLITE_SSH_PASSWORD', (string) config('services.inlislite.ssh_password', ''));
        $envSshPrivateKey = $this->envFile->get('INLISLITE_SSH_PRIVATE_KEY', (string) config('services.inlislite.ssh_private_key', ''));
        $envSshPassphrase = $this->envFile->get('INLISLITE_SSH_PASSPHRASE', (string) config('services.inlislite.ssh_passphrase', ''));

        $rawDbSshHost = (string) ($raw['inlislite_ssh_host'] ?? '');
        $dbSshHost = '';
        if ($rawDbSshHost !== '') {
            $decryptedHost = $this->decryptValue($rawDbSshHost);
            $dbSshHost = trim($decryptedHost !== '' ? $decryptedHost : $rawDbSshHost);
        }

        $sshPort = (int) ($envSshPort !== '' ? $envSshPort : ($raw['inlislite_ssh_port'] ?? 22));
        $sshPort = max(1, min(65535, $sshPort));

        $rawAuthType = $envSshAuthType !== '' ? $envSshAuthType : (string) ($raw['inlislite_ssh_auth_type'] ?? 'password');
        $authType = strtolower($rawAuthType) === 'key' ? 'key' : 'password';

        $sshHost = $envSshHost !== '' ? $envSshHost : $dbSshHost;
        $sshUsername = $envSshUsername !== '' ? $envSshUsername : trim((string) ($raw['inlislite_ssh_username'] ?? ''));
        $sshPassword = $envSshPassword !== '' ? $envSshPassword : $this->decryptValue((string) ($raw['inlislite_ssh_password'] ?? ''));
        $sshPrivateKey = $envSshPrivateKey !== '' ? $envSshPrivateKey : $this->decryptValue((string) ($raw['inlislite_ssh_private_key'] ?? ''));
        $sshPassphrase = $envSshPassphrase !== '' ? $envSshPassphrase : $this->decryptValue((string) ($raw['inlislite_ssh_passphrase'] ?? ''));

        $envDbHost = trim($this->envFile->get('INLISLITE_DB_HOST', (string) config('services.inlislite.db_host', '')));
        $envDbPort = trim($this->envFile->get('INLISLITE_DB_PORT', (string) config('services.inlislite.db_port', '')));
        $envDbDatabase = trim($this->envFile->get('INLISLITE_DB_DATABASE', (string) config('services.inlislite.db_database', '')));
        $envDbUsername = trim($this->envFile->get('INLISLITE_DB_USERNAME', (string) config('services.inlislite.db_username', '')));
        $envDbPassword = $this->envFile->get('INLISLITE_DB_PASSWORD', (string) config('services.inlislite.db_password', ''));
        $envMysqlBinary = trim($this->envFile->get('INLISLITE_MYSQL_BINARY', (string) config('services.inlislite.mysql_binary', '')));

        $dbPort = (int) ($envDbPort !== '' ? $envDbPort : ($raw['inlislite_db_port'] ?? 3306));
        $dbPort = max(1, min(65535, $dbPort));

        $dbHost = $envDbHost !== '' ? $envDbHost : (trim((string) ($raw['inlislite_db_host'] ?? '127.0.0.1')) ?: '127.0.0.1');
        $dbDatabase = $envDbDatabase !== '' ? $envDbDatabase : trim((string) ($raw['inlislite_db_database'] ?? 'inlislite_v3'));
        $dbUsername = $envDbUsername !== '' ? $envDbUsername : trim((string) ($raw['inlislite_db_username'] ?? 'root'));
        $dbPassword = $envDbPassword !== '' ? $envDbPassword : $this->decryptValue((string) ($raw['inlislite_db_password'] ?? ''));
        $mysqlBinary = $envMysqlBinary !== '' ? $envMysqlBinary : (trim((string) ($raw['inlislite_mysql_binary'] ?? 'mysql')) ?: 'mysql');

        $sendTime = trim((string) ($raw['inlislite_send_time'] ?? '07:30'));
        if (preg_match('/^\d{2}:\d{2}$/', $sendTime) !== 1) {
            $sendTime = '07:30';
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

        $dailyReportTime = trim((string) ($raw['inlislite_daily_report_time'] ?? '15:30'));
        if (preg_match('/^\d{2}:\d{2}$/', $dailyReportTime) !== 1) {
            $dailyReportTime = '15:30';
        }

        $dailyReportTemplate = trim((string) ($raw['inlislite_daily_report_template'] ?? ''));
        if ($dailyReportTemplate === '') {
            $dailyReportTemplate = self::DEFAULT_DAILY_REPORT_TEMPLATE;
        }

        $syncIntervalMinutes = (int) ($raw['inlislite_sync_interval_minutes'] ?? 10);
        if (! in_array($syncIntervalMinutes, self::ALLOWED_SYNC_INTERVALS, true)) {
            $syncIntervalMinutes = 10;
        }

        $loanTemplate = trim((string) ($raw['inlislite_loan_notif_template'] ?? ''));
        if ($loanTemplate === '') {
            $loanTemplate = self::DEFAULT_LOAN_TEMPLATE;
        }

        $returnTemplate = trim((string) ($raw['inlislite_return_notif_template'] ?? ''));
        if ($returnTemplate === '') {
            $returnTemplate = self::DEFAULT_RETURN_TEMPLATE;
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
            'sync_interval_minutes' => $syncIntervalMinutes,
            'target_perpustakaan_id' => $targetPerpustakaanId,
            'sync_months' => $syncMonths,
            'last_synced_at' => trim((string) ($raw['inlislite_last_synced_at'] ?? '')),
            'last_sync_summary' => $lastSyncSummary,
            'loan_notif_enabled' => ($raw['inlislite_loan_notif_enabled'] ?? '0') === '1',
            'loan_notif_template' => $loanTemplate,
            'return_notif_enabled' => ($raw['inlislite_return_notif_enabled'] ?? '0') === '1',
            'return_notif_template' => $returnTemplate,
            'daily_report_enabled' => ($raw['inlislite_daily_report_enabled'] ?? '1') === '1',
            'daily_report_time' => $dailyReportTime,
            'daily_report_template' => $dailyReportTemplate,
            'daily_report_last_sent_date' => trim((string) ($raw['inlislite_daily_report_last_sent_date'] ?? '')),
            'daily_report_last_sent_at' => trim((string) ($raw['inlislite_daily_report_last_sent_at'] ?? '')),
            'skip_holidays' => ($raw['inlislite_skip_holidays'] ?? '1') === '1',
            'custom_holidays' => trim((string) ($raw['inlislite_custom_holidays'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forFrontend(): array
    {
        $config = $this->config();
        $envSshHost = trim($this->envFile->get('INLISLITE_SSH_HOST', (string) config('services.inlislite.ssh_host', '')));
        $envSshUsername = trim($this->envFile->get('INLISLITE_SSH_USERNAME', (string) config('services.inlislite.ssh_username', '')));
        $envSshPassword = $this->envFile->get('INLISLITE_SSH_PASSWORD', (string) config('services.inlislite.ssh_password', ''));
        $envSshPrivateKey = $this->envFile->get('INLISLITE_SSH_PRIVATE_KEY', (string) config('services.inlislite.ssh_private_key', ''));
        $hasSshAuth = $config['ssh_auth_type'] === 'key'
            ? $config['ssh_private_key'] !== ''
            : $config['ssh_password'] !== '';
        $hasSshAuthInEnv = $config['ssh_auth_type'] === 'key'
            ? $envSshPrivateKey !== ''
            : $envSshPassword !== '';
        $sshReady = $config['ssh_host'] !== '' && $config['ssh_username'] !== '' && $hasSshAuth;
        $dbReady = $config['db_host'] !== '' && $config['db_database'] !== '' && $config['db_username'] !== '';
        $sshConfigInEnv = $envSshHost !== '' && $envSshUsername !== '' && $hasSshAuthInEnv;
        $dbConfigInEnv = trim($this->envFile->get('INLISLITE_DB_HOST', (string) config('services.inlislite.db_host', ''))) !== ''
            && trim($this->envFile->get('INLISLITE_DB_DATABASE', (string) config('services.inlislite.db_database', ''))) !== ''
            && trim($this->envFile->get('INLISLITE_DB_USERNAME', (string) config('services.inlislite.db_username', ''))) !== '';

        return [
            'inlislite_enabled' => $config['enabled'],
            'inlislite_send_time' => $config['send_time'],
            'inlislite_days_before' => $config['days_before'],
            'inlislite_message_template' => $config['message_template'],
            'inlislite_sync_enabled' => $config['sync_enabled'],
            'inlislite_sync_interval_minutes' => $config['sync_interval_minutes'],
            'allowed_sync_intervals' => self::ALLOWED_SYNC_INTERVALS,
            'inlislite_target_perpustakaan_id' => $config['target_perpustakaan_id'],
            'inlislite_sync_months' => $config['sync_months'],
            'last_synced_at' => $config['last_synced_at'],
            'last_sync_summary' => $config['last_sync_summary'],
            'inlislite_loan_notif_enabled' => $config['loan_notif_enabled'],
            'inlislite_loan_notif_template' => $config['loan_notif_template'],
            'default_loan_template' => self::DEFAULT_LOAN_TEMPLATE,
            'inlislite_return_notif_enabled' => $config['return_notif_enabled'],
            'inlislite_return_notif_template' => $config['return_notif_template'],
            'default_return_template' => self::DEFAULT_RETURN_TEMPLATE,
            'has_ssh_host' => $config['ssh_host'] !== '',
            'ssh_host_in_env' => $envSshHost !== '',
            'has_ssh_username' => $config['ssh_username'] !== '',
            'ssh_auth_type_label' => $config['ssh_auth_type'] === 'key' ? 'Private Key SSH' : 'Password SSH',
            'has_ssh_auth' => $hasSshAuth,
            'ssh_ready' => $sshReady,
            'db_ready' => $dbReady,
            'ssh_config_in_env' => $sshConfigInEnv,
            'has_db_host' => $config['db_host'] !== '',
            'has_db_database' => $config['db_database'] !== '',
            'has_db_username' => $config['db_username'] !== '',
            'db_config_in_env' => $dbConfigInEnv,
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
            'inlislite_skip_holidays' => $config['skip_holidays'],
            'inlislite_custom_holidays' => $config['custom_holidays'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $enabled = filter_var($data['inlislite_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $daysBefore = max(1, min(7, (int) ($data['inlislite_days_before'] ?? 1)));

        $values = [
            'inlislite_enabled' => $enabled ? '1' : '0',
            'inlislite_send_time' => trim((string) ($data['inlislite_send_time'] ?? '07:30')) ?: '07:30',
            'inlislite_days_before' => (string) $daysBefore,
            'inlislite_message_template' => trim((string) ($data['inlislite_message_template'] ?? '')) ?: self::DEFAULT_TEMPLATE,
        ];

        // Seluruh kredensial & konfigurasi SSH/DB INLISLite disimpan di .env, bukan di tabel site_settings.
        foreach (self::ENV_CONNECTION_KEYS as $settingKey => $meta) {
            if (array_key_exists($settingKey, self::SECRET_CLEAR_MAP)) {
                $clearFlag = filter_var($data[self::SECRET_CLEAR_MAP[$settingKey]] ?? false, FILTER_VALIDATE_BOOLEAN);
                $newValue = (string) ($data[$settingKey] ?? '');

                if ($clearFlag) {
                    $this->envFile->set($meta['env'], '');
                    config()->set('services.inlislite.'.$meta['config'], '');
                    $values[$settingKey] = '';
                } elseif ($newValue !== '') {
                    if ($this->envFile->set($meta['env'], $newValue)) {
                        config()->set('services.inlislite.'.$meta['config'], $newValue);
                        $values[$settingKey] = '';
                    } else {
                        $values[$settingKey] = Crypt::encryptString($newValue);
                    }
                } elseif ($this->envFile->get($meta['env'], '') !== '') {
                    $values[$settingKey] = '';
                }

                continue;
            }

            if (array_key_exists($settingKey, $data)) {
                $val = match ($settingKey) {
                    'inlislite_ssh_port' => (string) max(1, min(65535, (int) ($data[$settingKey] ?? 22))),
                    'inlislite_db_port' => (string) max(1, min(65535, (int) ($data[$settingKey] ?? 3306))),
                    'inlislite_ssh_auth_type' => strtolower((string) ($data[$settingKey] ?? 'password')) === 'key' ? 'key' : 'password',
                    'inlislite_db_host' => trim((string) ($data[$settingKey] ?? '127.0.0.1')) ?: '127.0.0.1',
                    'inlislite_mysql_binary' => trim((string) ($data[$settingKey] ?? 'mysql')) ?: 'mysql',
                    default => trim((string) ($data[$settingKey] ?? '')),
                };

                if ($settingKey === 'inlislite_ssh_host' && $val === '') {
                    if ($this->envFile->get($meta['env'], '') !== '') {
                        $values[$settingKey] = '';
                    }

                    continue;
                }

                if ($this->envFile->set($meta['env'], $val)) {
                    config()->set('services.inlislite.'.$meta['config'], $val);
                    $values[$settingKey] = '';
                } else {
                    $values[$settingKey] = $settingKey === 'inlislite_ssh_host'
                        ? Crypt::encryptString($val)
                        : $val;
                }
            } elseif ($this->envFile->get($meta['env'], '') !== '') {
                $values[$settingKey] = '';
            }
        }

        if (array_key_exists('inlislite_sync_enabled', $data)) {
            $values['inlislite_sync_enabled'] = filter_var($data['inlislite_sync_enabled'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_sync_interval_minutes', $data)) {
            $interval = (int) ($data['inlislite_sync_interval_minutes'] ?? 10);
            $values['inlislite_sync_interval_minutes'] = (string) (in_array($interval, self::ALLOWED_SYNC_INTERVALS, true) ? $interval : 10);
        }

        if (array_key_exists('inlislite_loan_notif_enabled', $data)) {
            $values['inlislite_loan_notif_enabled'] = filter_var($data['inlislite_loan_notif_enabled'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_loan_notif_template', $data)) {
            $values['inlislite_loan_notif_template'] = trim((string) ($data['inlislite_loan_notif_template'] ?? '')) ?: self::DEFAULT_LOAN_TEMPLATE;
        }

        if (array_key_exists('inlislite_return_notif_enabled', $data)) {
            $values['inlislite_return_notif_enabled'] = filter_var($data['inlislite_return_notif_enabled'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_return_notif_template', $data)) {
            $values['inlislite_return_notif_template'] = trim((string) ($data['inlislite_return_notif_template'] ?? '')) ?: self::DEFAULT_RETURN_TEMPLATE;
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
            $reportTime = trim((string) ($data['inlislite_daily_report_time'] ?? '15:30'));
            $values['inlislite_daily_report_time'] = preg_match('/^\d{2}:\d{2}$/', $reportTime) === 1 ? $reportTime : '15:30';
        }

        if (array_key_exists('inlislite_skip_holidays', $data)) {
            $values['inlislite_skip_holidays'] = filter_var($data['inlislite_skip_holidays'], FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if (array_key_exists('inlislite_custom_holidays', $data)) {
            $values['inlislite_custom_holidays'] = trim((string) ($data['inlislite_custom_holidays'] ?? ''));
        }

        if (array_key_exists('inlislite_daily_report_template', $data)) {
            $values['inlislite_daily_report_template'] = trim((string) ($data['inlislite_daily_report_template'] ?? '')) ?: self::DEFAULT_DAILY_REPORT_TEMPLATE;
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
