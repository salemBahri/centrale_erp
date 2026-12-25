<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\StateMachine\EnumValue;
use UnitEnum;

final class PermissionDenied extends DomainRuleException
{
    public const CODE = 'PERMISSION_DENIED';

    /** @param list<string> $anyOf */
    public static function forTransition(UnitEnum $from, UnitEnum $to, array $anyOf): self
    {
        $f = EnumValue::of($from);
        $t = EnumValue::of($to);

        return new self(
            self::CODE,
            "Transition {$f} -> {$t} requires one of: " . implode(', ', $anyOf) . '.',
            ['from' => $f, 'to' => $t, 'required_any_of' => implode(',', $anyOf)],
        );
    }

    public static function forAction(string $action, string $permission): self
    {
        return new self(
            self::CODE,
            "Action '{$action}' requires permission '{$permission}'.",
            ['action' => $action, 'required' => $permission],
        );
    }
}
