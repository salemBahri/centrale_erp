<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class UnitInUse extends DomainRuleException
{
    public const CODE = 'UNIT_IN_USE';

    public static function forFactor(string $code, int $items): self
    {
        return new self(
            self::CODE,
            "Unit '{$code}' is used by {$items} item(s): its factor can no longer change.",
            ['unit' => $code, 'items' => $items],
        );
    }
}
