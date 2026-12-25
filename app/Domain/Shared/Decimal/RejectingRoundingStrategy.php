<?php

declare(strict_types=1);

namespace App\Domain\Shared\Decimal;

use App\Domain\Shared\Exceptions\RoundingRequired;

/**
 * The only strategy shipped. The accounting rounding rule is an OPEN
 * decision (O6), so any value that would need rounding is refused.
 */
final class RejectingRoundingStrategy implements RoundingStrategy
{
    public function round(string $value, int $scale): string
    {
        throw RoundingRequired::for($value, $scale);
    }
}
