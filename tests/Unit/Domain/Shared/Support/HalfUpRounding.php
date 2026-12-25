<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared\Support;

use App\Domain\Shared\Decimal\RoundingStrategy;

/** Test-only strategy. It does NOT represent the company's rounding rule (O6). */
final class HalfUpRounding implements RoundingStrategy
{
    public function round(string $value, int $scale): string
    {
        $half = '0.' . str_repeat('0', $scale) . '5';
        $adjusted = str_starts_with($value, '-')
            ? bcsub($value, $half, 20)
            : bcadd($value, $half, 20);

        return bcadd($adjusted, '0', $scale);
    }
}
