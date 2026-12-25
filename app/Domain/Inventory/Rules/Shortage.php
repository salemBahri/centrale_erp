<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Shared\Quantity\Quantity;

final readonly class Shortage
{
    public function __construct(
        public int $productId,
        public Quantity $required,
        public Quantity $available,
    ) {}

    public function missing(): Quantity
    {
        return $this->required->subtract($this->available);
    }
}
