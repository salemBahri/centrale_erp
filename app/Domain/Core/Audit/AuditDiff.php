<?php

declare(strict_types=1);

namespace App\Domain\Core\Audit;

use DateTimeInterface;

/**
 * Computes what an audit entry stores. Only changed keys are kept. Hidden
 * keys (passwords...) are recorded as changed but never with their value;
 * ignored keys (timestamps, remember tokens) are dropped.
 */
final class AuditDiff
{
    public const HIDDEN = '[hidden]';

    /**
     * @param array<string, mixed> $old
     * @param array<string, mixed> $new
     * @param list<string> $hidden
     * @param list<string> $ignored
     * @return array{old: array<string, mixed>, new: array<string, mixed>}
     */
    public static function between(array $old, array $new, array $hidden = [], array $ignored = []): array
    {
        $keys = array_values(array_unique([...array_keys($old), ...array_keys($new)]));
        $before = [];
        $after = [];

        foreach ($keys as $key) {
            if (in_array($key, $ignored, true)) {
                continue;
            }

            if (self::normalize($old[$key] ?? null) === self::normalize($new[$key] ?? null)) {
                continue;
            }

            $isHidden = in_array($key, $hidden, true);

            if (array_key_exists($key, $old)) {
                $before[$key] = $isHidden ? self::HIDDEN : $old[$key];
            }

            if (array_key_exists($key, $new)) {
                $after[$key] = $isHidden ? self::HIDDEN : $new[$key];
            }
        }

        return ['old' => $before, 'new' => $after];
    }

    /**
     * For values given explicitly to an audit entry.
     *
     * @param array<string, mixed> $values
     * @param list<string> $hidden
     * @param list<string> $ignored
     * @return array<string, mixed>
     */
    public static function mask(array $values, array $hidden = [], array $ignored = []): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            if (in_array($key, $ignored, true)) {
                continue;
            }

            $result[$key] = in_array($key, $hidden, true) ? self::HIDDEN : $value;
        }

        return $result;
    }

    private static function normalize(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => (string) (int) $value,
            is_scalar($value) => (string) $value,
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $value instanceof DateTimeInterface => $value->format(DATE_ATOM),
            default => get_debug_type($value),
        };
    }
}
