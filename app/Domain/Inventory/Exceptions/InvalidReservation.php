<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidReservation extends DomainRuleException
{
    public const CODE = 'INVALID_RESERVATION';

    public static function because(string $why): self
    {
        return new self(self::CODE, "Invalid reservation: {$why}.", ['why' => $why]);
    }
}
