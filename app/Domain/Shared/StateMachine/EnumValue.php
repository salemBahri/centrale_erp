<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use BackedEnum;
use UnitEnum;

final class EnumValue
{
    public static function of(UnitEnum $case): string
    {
        return $case instanceof BackedEnum ? (string) $case->value : $case->name;
    }
}
