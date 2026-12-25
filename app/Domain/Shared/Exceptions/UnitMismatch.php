<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\Quantity\Unit;

final class UnitMismatch extends DomainRuleException
{
    public const CODE = 'UNIT_MISMATCH';

    public static function between(Unit $left, Unit $right): self
    {
        return new self(
            self::CODE,
            "Cannot combine unit '{$left->code}' with '{$right->code}'.",
            ['left' => $left->code, 'right' => $right->code],
        );
    }
}
