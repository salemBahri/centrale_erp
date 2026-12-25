<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\StateMachine\EnumValue;
use UnitEnum;

final class InvalidTransition extends DomainRuleException
{
    public const CODE = 'INVALID_TRANSITION';

    public static function between(UnitEnum $from, UnitEnum $to): self
    {
        $f = EnumValue::of($from);
        $t = EnumValue::of($to);

        return new self(self::CODE, "Transition {$f} -> {$t} is not allowed.", ['from' => $f, 'to' => $t]);
    }
}
