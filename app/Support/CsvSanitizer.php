<?php

namespace App\Support;

class CsvSanitizer
{
    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '' || $str === '-') {
            return $str;
        }

        if (preg_match('/^[\t\r=+\-@]/', ltrim($str, ' ')) === 1) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * @param  array<int|string, mixed>  $cells
     * @return array<int|string, string>
     */
    public static function row(array $cells): array
    {
        return array_map(self::cell(...), $cells);
    }
}
