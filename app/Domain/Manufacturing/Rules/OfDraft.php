<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Shared\Quantity\Quantity;

/** One OF to create: the line's own product and quantity. */
final readonly class OfDraft
{
    public function __construct(
        public int $lineId,
        public int $productId,
        public Quantity $quantity,
    ) {}
}
