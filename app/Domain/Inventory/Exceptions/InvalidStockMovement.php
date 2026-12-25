<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Quantity\Quantity;

final class InvalidStockMovement extends DomainRuleException
{
    public const CODE = 'INVALID_STOCK_MOVEMENT';

    public static function nonPositive(Quantity $quantity): self
    {
        return new self(self::CODE, "A stock movement needs a quantity greater than zero, got {$quantity}.", ['quantity' => $quantity->value()]);
    }

    public static function exceedsReserved(Quantity $quantity, Quantity $reserved): self
    {
        return new self(
            self::CODE,
            "Cannot use {$quantity} of the reservation: only {$reserved} is reserved.",
            ['quantity' => $quantity->value(), 'reserved' => $reserved->value()],
        );
    }

    public static function negativeStock(Quantity $quantity): self
    {
        return new self(self::CODE, "Physical stock cannot be negative, got {$quantity}.", ['quantity' => $quantity->value()]);
    }
}
