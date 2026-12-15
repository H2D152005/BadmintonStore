<?php

declare(strict_types=1);

namespace Store\Helpers;

final class Input
{
    public static function raw(array $source, string $key): string
    {
        return is_string($source[$key] ?? null) ? $source[$key] : '';
    }

    public static function field(array $source, string $key, int $max): string
    {
        $value = trim(self::raw($source, $key));
        if (strlen($value) > $max * 4 || !preg_match('/\A[^\x00-\x1F\x7F]{0,' . $max . '}\z/u', $value)) {
            return '';
        }
        return $value;
    }

    public static function password(array $source, string $key): string
    {
        $value = self::raw($source, $key);
        return strlen($value) <= 72 && !str_contains($value, "\0") ? $value : '';
    }

    public static function email(array $source, string $key): string
    {
        $value = strtolower(self::field($source, $key, 254));
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : '';
    }

    public static function integer(array $source, string $key, int $default = 0): int
    {
        $value = self::raw($source, $key);
        return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: $default;
    }

    public static function list(array $source, string $key, int $maxLength = 64): array
    {
        $values = $source[$key] ?? [];
        if (!is_array($values)) {
            return [];
        }
        return array_values(array_filter(array_slice($values, 0, 30), static fn ($value) =>
            is_string($value) && strlen($value) <= $maxLength
        ));
    }
}
