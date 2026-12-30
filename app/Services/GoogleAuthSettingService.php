<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

class GoogleAuthSettingService
{
    public const CACHE_KEY = 'google_auth:settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'google_auth_enabled' => '1',
        'google_auth_client_id' => '',
        'google_auth_client_secret' => '',
        'google_auth_redirect_uri' => '',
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
     *     db_client_id: string,
     *     db_client_secret: string,
     *     db_redirect_uri: string,
     *     env_client_id: string,
     *     env_client_secret: string,
     *     client_id: string,
     *     client_secret: string,
     *     default_redirect_uri: string,
     *     redirect_uri: string,
     *     is_configured: bool
     * }
     */
    public function config(): array
    {
        $raw = $this->raw();
        $dbClientId = trim((string) ($raw['google_auth_client_id'] ?? ''));
        $dbRedirectUri = trim((string) ($raw['google_auth_redirect_uri'] ?? ''));
        $encryptedSecret = (string) ($raw['google_auth_client_secret'] ?? '');
        $dbClientSecret = '';

        if ($encryptedSecret !== '') {
            try {
                $dbClientSecret = Crypt::decryptString($encryptedSecret);
            } catch (Throwable) {
                $dbClientSecret = '';
            }
        }

        $envClientId = trim((string) config('services.google.client_id', ''));
        $envClientSecret = trim((string) config('services.google.client_secret', ''));
        $envRedirectUri = trim((string) config('services.google.redirect', ''));

        $clientId = $dbClientId !== '' ? $dbClientId : $envClientId;
        $clientSecret = $dbClientSecret !== '' ? $dbClientSecret : $envClientSecret;
        $defaultRedirectUri = route('auth.google.callback');
        $redirectUri = $dbRedirectUri !== '' ? $dbRedirectUri : ($envRedirectUri !== '' ? $envRedirectUri : $defaultRedirectUri);

        return [
            'enabled' => ($raw['google_auth_enabled'] ?? '1') === '1',
            'db_client_id' => $dbClientId,
            'db_client_secret' => $dbClientSecret,
            'db_redirect_uri' => $dbRedirectUri,
            'env_client_id' => $envClientId,
            'env_client_secret' => $envClientSecret,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'default_redirect_uri' => $defaultRedirectUri,
            'redirect_uri' => $redirectUri,
            'is_configured' => $clientId !== '' && $clientSecret !== '',
        ];
    }

    public function isEnabled(): bool
    {
        return $this->config()['enabled'];
    }

    public function isConfigured(): bool
    {
        return $this->config()['is_configured'];
    }

    public function isReady(): bool
    {
        $cfg = $this->config();

        return $cfg['enabled'] && $cfg['is_configured'];
    }

    /**
     * @return array{
     *     enabled: bool,
     *     db_client_id: string,
     *     db_client_secret: string,
     *     db_redirect_uri: string,
     *     env_client_id: string,
     *     env_client_secret: string,
     *     client_id: string,
     *     client_secret: string,
     *     default_redirect_uri: string,
     *     redirect_uri: string,
     *     is_configured: bool
     * }
     */
    public function applyRuntimeConfig(): array
    {
        $cfg = $this->config();

        config()->set('services.google', [
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect' => $cfg['redirect_uri'],
        ]);

        return $cfg;
    }

    /**
     * @return array{
     *     google_auth_enabled: bool,
     *     google_auth_client_id: string,
     *     google_auth_redirect_uri: string,
     *     has_db_client_secret: bool,
     *     has_env_client_id: bool,
     *     has_env_client_secret: bool,
     *     is_configured: bool,
     *     effective_redirect_uri: string,
     *     default_redirect_uri: string,
     *     app_url: string
     * }
     */
    public function forFrontend(): array
    {
        $cfg = $this->config();

        return [
            'google_auth_enabled' => $cfg['enabled'],
            'google_auth_client_id' => $cfg['db_client_id'],
            'google_auth_redirect_uri' => $cfg['db_redirect_uri'],
            'has_db_client_secret' => $cfg['db_client_secret'] !== '',
            'has_env_client_id' => $cfg['env_client_id'] !== '',
            'has_env_client_secret' => $cfg['env_client_secret'] !== '',
            'is_configured' => $cfg['is_configured'],
            'effective_redirect_uri' => $cfg['redirect_uri'],
            'default_redirect_uri' => $cfg['default_redirect_uri'],
            'app_url' => rtrim((string) config('app.url'), '/'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $enabled = filter_var($data['google_auth_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $values = [
            'google_auth_enabled' => $enabled ? '1' : '0',
            'google_auth_client_id' => trim((string) ($data['google_auth_client_id'] ?? '')),
            'google_auth_redirect_uri' => trim((string) ($data['google_auth_redirect_uri'] ?? '')),
        ];

        $clearSecret = filter_var($data['clear_client_secret'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $newSecret = (string) ($data['google_auth_client_secret'] ?? '');

        if ($clearSecret) {
            $values['google_auth_client_secret'] = '';
        } elseif ($newSecret !== '') {
            $values['google_auth_client_secret'] = Crypt::encryptString($newSecret);
        }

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
