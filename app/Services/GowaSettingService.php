<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class GowaSettingService
{
    public const CACHE_KEY = 'gowa:settings';

    public const DEFAULT_TEMPLATE = <<<'TEXT'
*[SITEMO NPP] Permohonan Penghubungan Akun Mitra*

Pemohon: {nama_pemohon} ({email_pemohon})
Perpustakaan: {nama_perpustakaan}
NPP: {npp}
Wilayah: {wilayah}
Keterangan: {catatan}

Silakan tinjau dan proses persetujuan melalui panel Admin Bidang:
{link_persetujuan}
TEXT;

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'gowa_enabled' => '0',
        'gowa_base_url' => '',
        'gowa_username' => '',
        'gowa_password' => '',
        'gowa_device_id' => '',
        'gowa_admin_bidang_phones' => '',
        'gowa_message_template' => self::DEFAULT_TEMPLATE,
        'gowa_timeout' => '10',
        'gowa_account_connected' => '0',
        'gowa_account_name' => '',
        'gowa_account_phone' => '',
        'gowa_account_checked_at' => '',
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
     *     base_url: string,
     *     username: string,
     *     password: string,
     *     device_id: string,
     *     admin_bidang_phones: string,
     *     message_template: string,
     *     timeout: int,
     *     account_connected: bool,
     *     account_name: string,
     *     account_phone: string,
     *     account_checked_at: string
     * }
     */
    public function config(): array
    {
        $raw = $this->raw();
        $encryptedPassword = (string) ($raw['gowa_password'] ?? '');
        $password = '';

        if ($encryptedPassword !== '') {
            try {
                $password = Crypt::decryptString($encryptedPassword);
            } catch (Throwable) {
                $password = '';
            }
        }

        $timeout = (int) ($raw['gowa_timeout'] ?? 10);
        if ($timeout < 3) {
            $timeout = 3;
        } elseif ($timeout > 30) {
            $timeout = 30;
        }

        $template = trim((string) ($raw['gowa_message_template'] ?? ''));
        if ($template === '') {
            $template = self::DEFAULT_TEMPLATE;
        }

        return [
            'enabled' => ($raw['gowa_enabled'] ?? '0') === '1',
            'base_url' => rtrim(trim((string) ($raw['gowa_base_url'] ?? '')), '/'),
            'username' => trim((string) ($raw['gowa_username'] ?? '')),
            'password' => $password,
            'device_id' => trim((string) ($raw['gowa_device_id'] ?? '')),
            'admin_bidang_phones' => trim((string) ($raw['gowa_admin_bidang_phones'] ?? '')),
            'message_template' => $template,
            'timeout' => $timeout,
            'account_connected' => ($raw['gowa_account_connected'] ?? '0') === '1',
            'account_name' => trim((string) ($raw['gowa_account_name'] ?? '')),
            'account_phone' => trim((string) ($raw['gowa_account_phone'] ?? '')),
            'account_checked_at' => trim((string) ($raw['gowa_account_checked_at'] ?? '')),
        ];
    }

    /**
     * @return array{
     *     gowa_enabled: bool,
     *     gowa_base_url: string,
     *     gowa_username: string,
     *     gowa_device_id: string,
     *     gowa_admin_bidang_phones: string,
     *     gowa_message_template: string,
     *     gowa_timeout: int,
     *     has_password: bool,
     *     default_template: string,
     *     account_connected: bool,
     *     account_name: string,
     *     account_phone: string,
     *     account_checked_at: string
     * }
     */
    public function forFrontend(): array
    {
        $config = $this->config();

        return [
            'gowa_enabled' => $config['enabled'],
            'gowa_base_url' => $config['base_url'],
            'gowa_username' => $config['username'],
            'gowa_device_id' => $config['device_id'],
            'gowa_admin_bidang_phones' => $config['admin_bidang_phones'],
            'gowa_message_template' => $config['message_template'],
            'gowa_timeout' => $config['timeout'],
            'has_password' => $config['password'] !== '',
            'default_template' => self::DEFAULT_TEMPLATE,
            'account_connected' => $config['account_connected'],
            'account_name' => $config['account_name'],
            'account_phone' => $config['account_phone'],
            'account_checked_at' => $config['account_checked_at'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $current = $this->config();
        $enabled = filter_var($data['gowa_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $timeout = (int) ($data['gowa_timeout'] ?? 10);
        if ($timeout < 3) {
            $timeout = 3;
        } elseif ($timeout > 30) {
            $timeout = 30;
        }

        $newBaseUrl = rtrim(trim((string) ($data['gowa_base_url'] ?? '')), '/');
        $newDeviceId = trim((string) ($data['gowa_device_id'] ?? ''));

        $values = [
            'gowa_enabled' => $enabled ? '1' : '0',
            'gowa_base_url' => $newBaseUrl,
            'gowa_username' => trim((string) ($data['gowa_username'] ?? '')),
            'gowa_device_id' => $newDeviceId,
            'gowa_admin_bidang_phones' => trim((string) ($data['gowa_admin_bidang_phones'] ?? '')),
            'gowa_message_template' => trim((string) ($data['gowa_message_template'] ?? '')) ?: self::DEFAULT_TEMPLATE,
            'gowa_timeout' => (string) $timeout,
        ];

        if ($newBaseUrl === '' || $newBaseUrl !== $current['base_url'] || $newDeviceId !== $current['device_id']) {
            $values['gowa_account_connected'] = '0';
            $values['gowa_account_name'] = '';
            $values['gowa_account_phone'] = '';
            $values['gowa_account_checked_at'] = '';
        }

        $clearPassword = filter_var($data['clear_password'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $newPassword = (string) ($data['gowa_password'] ?? '');

        if ($clearPassword) {
            $values['gowa_password'] = '';
        } elseif ($newPassword !== '') {
            $values['gowa_password'] = Crypt::encryptString($newPassword);
        }

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $this->forget();
    }

    public function saveAccountStatus(bool $connected, string $accountName = '', string $phone = ''): void
    {
        $values = [
            'gowa_account_connected' => $connected ? '1' : '0',
            'gowa_account_name' => trim($accountName),
            'gowa_account_phone' => trim($phone),
            'gowa_account_checked_at' => now()->format('d M Y H:i:s'),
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
}
