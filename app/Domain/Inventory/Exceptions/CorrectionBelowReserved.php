<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Quantity\Quantity;

final class CorrectionBelowReserved extends DomainRuleException
{
    public const CODE = 'CORRECTION_BELOW_RESERVED';

    public static function of(Quantity $newPhysical, Quantity $reserved): self
    {
        return new self(
            self::CODE,
            "Cannot correct physical stock to {$newPhysical}: {$reserved} is reserved.",
            ['new_physical' => $newPhysical->value(), 'reserved' => $reserved->value()],
        );
    }
}
