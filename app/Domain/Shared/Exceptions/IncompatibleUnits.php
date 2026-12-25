<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\Quantity\Unit;

final class IncompatibleUnits extends DomainRuleException
{
    public const CODE = 'INCOMPATIBLE_UNITS';

    public static function between(Unit $from, Unit $to): self
    {
        return new self(
            self::CODE,
            "Cannot convert '{$from->code}' to '{$to->code}': they measure different things.",
            ['from' => $from->code, 'to' => $to->code],
        );
    }
}
