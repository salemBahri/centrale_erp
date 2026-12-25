<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Sales\Enums\OrderLineKind;
use App\Domain\Shared\Exceptions\DomainRuleException;

/** Service and resale lines: whether they get an OF is an OPEN decision (O18). */
final class OfEligibilityUndecided extends DomainRuleException
{
    public const CODE = 'OF_ELIGIBILITY_UNDECIDED';

    public static function forLine(int $lineId, OrderLineKind $kind): self
    {
        return new self(
            self::CODE,
            "Line {$lineId} is of kind '{$kind->value}': whether it creates an OF has not been decided.",
            ['line_id' => $lineId, 'kind' => $kind->value],
        );
    }
}
