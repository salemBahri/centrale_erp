<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Shared\Quantity\Quantity;

/** The single movement that takes an OF's finished goods out of stock at delivery. */
final readonly class FinishedGoodsIssue
{
    public function __construct(
        public int $ofId,
        public int $productId,
        public Quantity $quantity,
    ) {}
}
