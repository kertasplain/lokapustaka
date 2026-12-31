<?php

namespace App\Services;

class EnvFileService
{
    private string $envPath;

    public function __construct(?string $envPath = null)
    {
        $this->envPath = $envPath ?? base_path('.env');
    }

    public function get(string $key, string $fallback = ''): string
    {
        if (preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
            return $fallback;
        }

        if (! is_file($this->envPath) || ! is_readable($this->envPath)) {
            return $fallback;
        }

        $content = file_get_contents($this->envPath);
        if ($content === false) {
            return $fallback;
        }

        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $content, $matches) !== 1) {
            return $fallback;
        }

        $value = trim($matches[1]);

        if (
            strlen($value) >= 2
            && $value[0] === '"'
            && $value[strlen($value) - 1] === '"'
        ) {
            $value = strtr(substr($value, 1, -1), [
                '\\n' => "\n",
                '\\"' => '"',
                '\\\\' => '\\',
            ]);
        } elseif (
            strlen($value) >= 2
            && $value[0] === "'"
            && $value[strlen($value) - 1] === "'"
        ) {
            $value = substr($value, 1, -1);
        }

        return $value !== '' ? $value : $fallback;
    }

    public function set(string $key, string $value): bool
    {
        if (preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
            return false;
        }

        if (! is_file($this->envPath) || ! is_readable($this->envPath) || ! is_writable($this->envPath)) {
            return false;
        }

        $content = file_get_contents($this->envPath);
        if ($content === false) {
            return false;
        }

        $cleanValue = str_replace(["\r\n", "\r"], "\n", trim($value));
        $encoded = preg_match('/[\s#"\'=]/', $cleanValue) === 1
            ? '"'.str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $cleanValue).'"'
            : $cleanValue;

        $line = $key.'='.$encoded;
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $content) === 1) {
            $updated = preg_replace_callback($pattern, static fn (): string => $line, $content, 1);
        } else {
            $separator = $content !== '' && ! str_ends_with($content, "\n") ? PHP_EOL : '';
            $updated = $content.$separator.$line.PHP_EOL;
        }

        if (! is_string($updated)) {
            return false;
        }

        return file_put_contents($this->envPath, $updated, LOCK_EX) !== false;
    }
}
