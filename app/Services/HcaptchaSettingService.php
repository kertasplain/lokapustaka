<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HcaptchaSettingService
{
    public const CACHE_KEY = 'hcaptcha:settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'hcaptcha_enabled' => '0',
        'hcaptcha_site_key' => '',
        'hcaptcha_secret_key' => '',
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
     *     db_site_key: string,
     *     db_secret_key: string,
     *     env_site_key: string,
     *     env_secret_key: string,
     *     site_key: string,
     *     secret_key: string,
     *     verify_url: string,
     *     timeout: int,
     *     is_configured: bool,
     *     is_ready: bool
     * }
     */
    public function config(): array
    {
        $raw = $this->raw();
        $dbSiteKey = trim((string) ($raw['hcaptcha_site_key'] ?? ''));
        $encryptedSecret = (string) ($raw['hcaptcha_secret_key'] ?? '');
        $dbSecretKey = '';

        if ($encryptedSecret !== '') {
            try {
                $dbSecretKey = Crypt::decryptString($encryptedSecret);
            } catch (Throwable) {
                $dbSecretKey = '';
            }
        }

        $envSiteKey = trim((string) config('services.hcaptcha.site_key', ''));
        $envSecretKey = trim((string) config('services.hcaptcha.secret_key', ''));
        $verifyUrl = trim((string) config('services.hcaptcha.verify_url', 'https://api.hcaptcha.com/siteverify'));
        $timeout = max(3, min(30, (int) config('services.hcaptcha.timeout', 8)));

        $siteKey = $dbSiteKey !== '' ? $dbSiteKey : $envSiteKey;
        $secretKey = $dbSecretKey !== '' ? $dbSecretKey : $envSecretKey;
        $enabled = ($raw['hcaptcha_enabled'] ?? '0') === '1';
        $isConfigured = $siteKey !== '' && $secretKey !== '';

        return [
            'enabled' => $enabled,
            'db_site_key' => $dbSiteKey,
            'db_secret_key' => $dbSecretKey,
            'env_site_key' => $envSiteKey,
            'env_secret_key' => $envSecretKey,
            'site_key' => $siteKey,
            'secret_key' => $secretKey,
            'verify_url' => $verifyUrl !== '' ? $verifyUrl : 'https://api.hcaptcha.com/siteverify',
            'timeout' => $timeout,
            'is_configured' => $isConfigured,
            'is_ready' => $enabled && $isConfigured,
        ];
    }

    public function isReady(): bool
    {
        return $this->config()['is_ready'];
    }

    /**
     * @return array{
     *     hcaptcha_enabled: bool,
     *     hcaptcha_site_key: string,
     *     has_secret_key: bool,
     *     has_env_site_key: bool,
     *     has_env_secret_key: bool,
     *     using_env_site_key: bool,
     *     using_env_secret_key: bool,
     *     is_configured: bool,
     *     is_ready: bool
     * }
     */
    public function forFrontend(): array
    {
        $cfg = $this->config();

        return [
            'hcaptcha_enabled' => $cfg['enabled'],
            'hcaptcha_site_key' => $cfg['db_site_key'],
            'has_secret_key' => $cfg['db_secret_key'] !== '',
            'has_env_site_key' => $cfg['env_site_key'] !== '',
            'has_env_secret_key' => $cfg['env_secret_key'] !== '',
            'using_env_site_key' => $cfg['db_site_key'] === '' && $cfg['env_site_key'] !== '',
            'using_env_secret_key' => $cfg['db_secret_key'] === '' && $cfg['env_secret_key'] !== '',
            'is_configured' => $cfg['is_configured'],
            'is_ready' => $cfg['is_ready'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $enabled = filter_var($data['hcaptcha_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $values = [
            'hcaptcha_enabled' => $enabled ? '1' : '0',
            'hcaptcha_site_key' => trim((string) ($data['hcaptcha_site_key'] ?? '')),
        ];

        $clearSecret = filter_var($data['clear_secret_key'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $newSecret = trim((string) ($data['hcaptcha_secret_key'] ?? ''));

        if ($clearSecret) {
            $values['hcaptcha_secret_key'] = '';
        } elseif ($newSecret !== '') {
            $values['hcaptcha_secret_key'] = Crypt::encryptString($newSecret);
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
     * @return array{ok: bool, error: string|null}
     */
    public function verifyToken(?string $token, ?string $remoteIp = null): array
    {
        $cfg = $this->config();

        if (! $cfg['is_ready']) {
            return ['ok' => true, 'error' => null];
        }

        $responseToken = trim((string) $token);
        if ($responseToken === '') {
            return [
                'ok' => false,
                'error' => 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.',
            ];
        }

        try {
            $payload = [
                'secret' => $cfg['secret_key'],
                'response' => $responseToken,
                'sitekey' => $cfg['site_key'],
            ];

            if ($remoteIp !== null && trim($remoteIp) !== '') {
                $payload['remoteip'] = trim($remoteIp);
            }

            $response = Http::timeout($cfg['timeout'])
                ->asForm()
                ->acceptJson()
                ->post($cfg['verify_url'], $payload);

            if ($response->successful() && $response->json('success') === true) {
                return ['ok' => true, 'error' => null];
            }

            Log::warning('Verifikasi hCaptcha gagal.', [
                'status' => $response->status(),
                'error_codes' => $response->json('error-codes'),
                'ip' => $remoteIp,
            ]);

            return [
                'ok' => false,
                'error' => 'Verifikasi hCaptcha gagal atau kedaluwarsa. Silakan ulangi verifikasi.',
            ];
        } catch (Throwable $e) {
            Log::warning('Tidak dapat terhubung ke server verifikasi hCaptcha.', [
                'exception' => $e::class,
                'error' => $e->getMessage(),
                'ip' => $remoteIp,
            ]);

            return [
                'ok' => false,
                'error' => 'Tidak dapat terhubung ke layanan verifikasi hCaptcha. Silakan coba beberapa saat lagi.',
            ];
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
