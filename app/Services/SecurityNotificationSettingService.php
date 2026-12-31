<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

class SecurityNotificationSettingService
{
    public const CACHE_KEY = 'security_notif:settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'security_notif_enabled' => '0',
        'security_notif_recipients' => '',
        'security_notif_login_enabled' => '1',
        'security_notif_login_scope' => 'all',
        'security_notif_bot_enabled' => '1',
        'security_notif_foreign_ip_enabled' => '1',
        'security_notif_foreign_ip_mode' => 'foreign_country',
        'security_notif_allowed_countries' => 'ID',
        'security_notif_trusted_ips' => '',
        'security_notif_foreign_ip_scope' => 'sensitive',
        'security_notif_cooldown_minutes' => '15',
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
     *     recipients_raw: string,
     *     login_enabled: bool,
     *     login_scope: string,
     *     bot_enabled: bool,
     *     foreign_ip_enabled: bool,
     *     foreign_ip_mode: string,
     *     allowed_countries_raw: string,
     *     allowed_countries: list<string>,
     *     trusted_ips_raw: string,
     *     trusted_ips: list<string>,
     *     foreign_ip_scope: string,
     *     cooldown_minutes: int,
     * }
     */
    public function config(): array
    {
        $raw = $this->raw();

        $loginScope = in_array($raw['security_notif_login_scope'] ?? 'all', ['all', 'admin'], true)
            ? (string) $raw['security_notif_login_scope']
            : 'all';

        $foreignIpMode = in_array($raw['security_notif_foreign_ip_mode'] ?? 'foreign_country', ['foreign_country', 'non_whitelist'], true)
            ? (string) $raw['security_notif_foreign_ip_mode']
            : 'foreign_country';

        $foreignIpScope = in_array($raw['security_notif_foreign_ip_scope'] ?? 'sensitive', ['sensitive', 'all'], true)
            ? (string) $raw['security_notif_foreign_ip_scope']
            : 'sensitive';

        $allowedCountriesRaw = trim((string) ($raw['security_notif_allowed_countries'] ?? 'ID'));
        $allowedCountries = $this->parseCountries($allowedCountriesRaw);
        if ($allowedCountries === []) {
            $allowedCountries = ['ID'];
        }

        $trustedIpsRaw = trim((string) ($raw['security_notif_trusted_ips'] ?? ''));
        $trustedIps = $this->parseTrustedIps($trustedIpsRaw);

        $cooldown = (int) ($raw['security_notif_cooldown_minutes'] ?? 15);
        $cooldown = max(1, min(1440, $cooldown));

        return [
            'enabled' => ($raw['security_notif_enabled'] ?? '0') === '1',
            'recipients_raw' => trim((string) ($raw['security_notif_recipients'] ?? '')),
            'login_enabled' => ($raw['security_notif_login_enabled'] ?? '1') === '1',
            'login_scope' => $loginScope,
            'bot_enabled' => ($raw['security_notif_bot_enabled'] ?? '1') === '1',
            'foreign_ip_enabled' => ($raw['security_notif_foreign_ip_enabled'] ?? '1') === '1',
            'foreign_ip_mode' => $foreignIpMode,
            'allowed_countries_raw' => $allowedCountriesRaw !== '' ? $allowedCountriesRaw : 'ID',
            'allowed_countries' => $allowedCountries,
            'trusted_ips_raw' => $trustedIpsRaw,
            'trusted_ips' => $trustedIps,
            'foreign_ip_scope' => $foreignIpScope,
            'cooldown_minutes' => $cooldown,
        ];
    }

    /**
     * @return array{
     *     security_notif_enabled: bool,
     *     security_notif_recipients: string,
     *     security_notif_login_enabled: bool,
     *     security_notif_login_scope: string,
     *     security_notif_bot_enabled: bool,
     *     security_notif_foreign_ip_enabled: bool,
     *     security_notif_foreign_ip_mode: string,
     *     security_notif_allowed_countries: string,
     *     security_notif_trusted_ips: string,
     *     security_notif_foreign_ip_scope: string,
     *     security_notif_cooldown_minutes: int,
     * }
     */
    public function forFrontend(): array
    {
        $cfg = $this->config();

        return [
            'security_notif_enabled' => $cfg['enabled'],
            'security_notif_recipients' => $cfg['recipients_raw'],
            'security_notif_login_enabled' => $cfg['login_enabled'],
            'security_notif_login_scope' => $cfg['login_scope'],
            'security_notif_bot_enabled' => $cfg['bot_enabled'],
            'security_notif_foreign_ip_enabled' => $cfg['foreign_ip_enabled'],
            'security_notif_foreign_ip_mode' => $cfg['foreign_ip_mode'],
            'security_notif_allowed_countries' => $cfg['allowed_countries_raw'],
            'security_notif_trusted_ips' => $cfg['trusted_ips_raw'],
            'security_notif_foreign_ip_scope' => $cfg['foreign_ip_scope'],
            'security_notif_cooldown_minutes' => $cfg['cooldown_minutes'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        $allowedCountries = implode(', ', $this->parseCountries((string) ($data['security_notif_allowed_countries'] ?? 'ID')) ?: ['ID']);
        $cooldown = max(1, min(1440, (int) ($data['security_notif_cooldown_minutes'] ?? 15)));

        $values = [
            'security_notif_enabled' => filter_var($data['security_notif_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'security_notif_recipients' => trim((string) ($data['security_notif_recipients'] ?? '')),
            'security_notif_login_enabled' => filter_var($data['security_notif_login_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'security_notif_login_scope' => in_array($data['security_notif_login_scope'] ?? 'all', ['all', 'admin'], true)
                ? (string) $data['security_notif_login_scope']
                : 'all',
            'security_notif_bot_enabled' => filter_var($data['security_notif_bot_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'security_notif_foreign_ip_enabled' => filter_var($data['security_notif_foreign_ip_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'security_notif_foreign_ip_mode' => in_array($data['security_notif_foreign_ip_mode'] ?? 'foreign_country', ['foreign_country', 'non_whitelist'], true)
                ? (string) $data['security_notif_foreign_ip_mode']
                : 'foreign_country',
            'security_notif_allowed_countries' => $allowedCountries,
            'security_notif_trusted_ips' => trim((string) ($data['security_notif_trusted_ips'] ?? '')),
            'security_notif_foreign_ip_scope' => in_array($data['security_notif_foreign_ip_scope'] ?? 'sensitive', ['sensitive', 'all'], true)
                ? (string) $data['security_notif_foreign_ip_scope']
                : 'sensitive',
            'security_notif_cooldown_minutes' => (string) $cooldown,
        ];

        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        $this->forget();
    }

    public function isIpTrusted(string $ip): bool
    {
        $trustedIps = $this->config()['trusted_ips'];
        if ($trustedIps === [] || trim($ip) === '') {
            return false;
        }

        try {
            return IpUtils::checkIp($ip, $trustedIps);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function parseCountries(string $raw): array
    {
        $parts = preg_split('/[\r\n,;|\s]+/', $raw) ?: [];
        $codes = [];

        foreach ($parts as $part) {
            $code = strtoupper(trim($part));
            if (preg_match('/^[A-Z]{2}$/', $code) === 1 && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return array_values($codes);
    }

    /**
     * @return list<string>
     */
    private function parseTrustedIps(string $raw): array
    {
        $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $entries = [];

        foreach ($parts as $part) {
            $candidate = trim($part);
            if ($candidate !== '' && ! in_array($candidate, $entries, true)) {
                $entries[] = $candidate;
            }
        }

        return array_values($entries);
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
