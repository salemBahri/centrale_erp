<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\Quantity\Unit;

final class UnknownUnit extends DomainRuleException
{
    public const CODE = 'UNKNOWN_UNIT';

    public static function forUnit(Unit $unit): self
    {
        return new self(self::CODE, "Unit '{$unit->code}' is not in the unit catalog.", ['unit' => $unit->code]);
    }
}
