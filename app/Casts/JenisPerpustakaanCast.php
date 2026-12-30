<?php

namespace App\Casts;

use App\Enums\JenisPerpustakaan;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<JenisPerpustakaan|string|null, JenisPerpustakaan|string|null>
 */
class JenisPerpustakaanCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): JenisPerpustakaan|string|null
    {
        if ($value === null) {
            return null;
        }

        $stringValue = (string) $value;

        return JenisPerpustakaan::tryFrom($stringValue) ?? $stringValue;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof JenisPerpustakaan ? $value->value : (string) $value;
    }
}
