<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Quantity\Quantity;

final class InvalidStockLevel extends DomainRuleException
{
    public const CODE = 'INVALID_STOCK_LEVEL';

    public static function of(Quantity $physical, Quantity $reserved): self
    {
        return new self(
            self::CODE,
            "Invalid stock level: physical {$physical}, reserved {$reserved} (both must be >= 0 and reserved <= physical).",
            ['physical' => $physical->value(), 'reserved' => $reserved->value()],
        );
    }
}
