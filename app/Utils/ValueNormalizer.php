<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

class ValueNormalizer
{
    public static function string(mixed $value, string $default = ''): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $default;
    }

    public static function nullableString(mixed $value, bool $trim = false): ?string
    {
        if (is_string($value)) {
            $normalized = $trim ? trim($value) : $value;

            return $normalized !== '' ? $normalized : null;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    public static function requireString(mixed $value, string $label): string
    {
        $normalized = self::nullableString($value);

        if ($normalized !== null) {
            return $normalized;
        }

        throw new RuntimeException($label.' is missing or invalid.');
    }

    /**
     * @return list<string>
     */
    public static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $item): bool => is_string($item) && $item !== ''));
    }

    public static function nullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    public static function int(mixed $value, int $default = 0): int
    {
        return self::nullableInt($value) ?? $default;
    }

    public static function requireInt(mixed $value, string $label): int
    {
        $normalized = self::nullableInt($value);

        if ($normalized !== null) {
            return $normalized;
        }

        throw new RuntimeException($label.' is missing or invalid.');
    }

    public static function requireFloat(mixed $value, string $label): float
    {
        if (is_float($value) || is_int($value)) {
            return (float) $value;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        throw new RuntimeException($label.' is missing or invalid.');
    }

    public static function requireIntOrString(mixed $value, string $label): int|string
    {
        if (is_int($value) || is_string($value)) {
            return $value;
        }

        if (is_float($value)) {
            return (int) $value;
        }

        throw new RuntimeException($label.' is missing or invalid.');
    }

    public static function bool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOL);
        }

        return (bool) $value;
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function array(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function record(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recordList(mixed $records): array
    {
        if (! is_array($records)) {
            return [];
        }

        $normalized = [];

        foreach ($records as $record) {
            if (is_array($record)) {
                /** @var array<string, mixed> $record */
                $normalized[] = $record;
            }
        }

        return $normalized;
    }
}
