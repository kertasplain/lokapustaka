<?php

namespace App\Support;

class UrlSafetyValidator
{
    /**
     * @var list<string>
     */
    private const BLOCKED_HOSTS = [
        'localhost',
        'metadata',
        'metadata.google.internal',
    ];

    /**
     * @var list<string>
     */
    private const BLOCKED_SUFFIXES = [
        '.localhost',
        '.local',
        '.internal',
        '.lan',
        '.home.arpa',
    ];

    public static function isSafePublicHttpUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $rawHost = (string) ($parsed['host'] ?? '');
        $host = strtolower(rtrim(trim($rawHost, '[]'), '.'));
        if ($host === '') {
            return false;
        }

        if (in_array($host, self::BLOCKED_HOSTS, true)) {
            return false;
        }

        foreach (self::BLOCKED_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return false;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::isPublicIp($host);
        }

        $resolved = @gethostbynamel($host);
        if (is_array($resolved) && $resolved !== []) {
            foreach ($resolved as $ip) {
                if (! self::isPublicIp($ip)) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) !== false;
    }
}
