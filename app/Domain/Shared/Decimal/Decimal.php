<?php

declare(strict_types=1);

namespace App\Domain\Shared\Decimal;

use App\Domain\Shared\Exceptions\InvalidDecimal;
use App\Domain\Shared\Exceptions\RoundingRequired;

final class Decimal
{
    public static function assertValid(string $value): void
    {
        if (preg_match('/^-?\d+(\.\d+)?$/', $value) !== 1) {
            throw InvalidDecimal::forValue($value);
        }
    }

    public static function decimalsOf(string $value): int
    {
        $pos = strpos($value, '.');

        return $pos === false ? 0 : strlen($value) - $pos - 1;
    }

    /**
     * Returns $value with exactly $scale decimals. Extra decimals that are
     * all zeros are dropped; any other extra decimals go through $rounding.
     */
    public static function fit(string $value, int $scale, RoundingStrategy $rounding): string
    {
        self::assertValid($value);

        $decimals = self::decimalsOf($value);

        if ($decimals > $scale && bccomp(bcadd($value, '0', $scale), $value, $decimals) !== 0) {
            $rounded = $rounding->round($value, $scale);

            if (preg_match('/^-?\d+(\.\d+)?$/', $rounded) !== 1 || self::decimalsOf($rounded) > $scale) {
                throw RoundingRequired::badStrategyResult($value, $scale, $rounded);
            }

            $value = $rounded;
        }

        $out = bcadd($value, '0', $scale);

        return bccomp($out, '0', $scale) === 0 ? bcadd('0', '0', $scale) : $out;
    }
}
