<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Shared\Quantity\Quantity;

final readonly class ReservationRequest
{
    public function __construct(
        public int $productId,
        public Quantity $quantity,
    ) {}
}
