<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Money\Money;
use App\Domain\Shared\Quantity\Quantity;

final readonly class MaterialCostLine
{
    public function __construct(
        public int $productId,
        public Quantity $quantity,
        public Money $unitCost,
        public Money $cost,
    ) {}
}
