<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\StateMachine\EnumValue;
use UnitEnum;

final class GuardFailed extends DomainRuleException
{
    public const CODE = 'GUARD_FAILED';

    public static function forFact(string $fact, UnitEnum $from, UnitEnum $to): self
    {
        $f = EnumValue::of($from);
        $t = EnumValue::of($to);

        return new self(
            self::CODE,
            "Transition {$f} -> {$t} is blocked: condition '{$fact}' is not satisfied.",
            ['fact' => $fact, 'from' => $f, 'to' => $t],
        );
    }
}
