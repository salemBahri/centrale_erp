<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\StateMachine\EnumValue;
use UnitEnum;

final class ReasonRequired extends DomainRuleException
{
    public const CODE = 'REASON_REQUIRED';

    public static function forTransition(UnitEnum $from, UnitEnum $to): self
    {
        $f = EnumValue::of($from);
        $t = EnumValue::of($to);

        return new self(self::CODE, "Transition {$f} -> {$t} requires a reason.", ['from' => $f, 'to' => $t]);
    }

    public static function forAction(string $action): self
    {
        return new self(self::CODE, "Action '{$action}' requires a reason.", ['action' => $action]);
    }
}
