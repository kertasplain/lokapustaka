<?php

namespace App\Support;

use Illuminate\Foundation\Http\FormRequest;

class Uppercase
{
    public static function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_strtoupper(trim((string) $value), 'UTF-8');
    }

    public static function nullableText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : mb_strtoupper($trimmed, 'UTF-8');
    }

    public static function lowercaseEmail(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : mb_strtolower($trimmed, 'UTF-8');
    }

    /**
     * @param  list<string>  $uppercaseFields
     * @param  list<string>  $emailFields
     */
    public static function applyToRequest(
        FormRequest $request,
        array $uppercaseFields,
        array $emailFields = [],
    ): void {
        $merged = [];

        foreach ($uppercaseFields as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $value = $request->input($field);
            if ($value !== null && is_string($value)) {
                $merged[$field] = self::text($value);
            }
        }

        foreach ($emailFields as $field) {
            if (! $request->filled($field)) {
                continue;
            }

            $value = $request->input($field);
            if (is_string($value)) {
                $merged[$field] = self::lowercaseEmail($value);
            }
        }

        if ($merged !== []) {
            $request->merge($merged);
        }
    }
}
