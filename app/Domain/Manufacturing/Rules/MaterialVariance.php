<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Shared\Quantity\Quantity;

final readonly class MaterialVariance
{
    /** @param ?bool $exceedsThreshold null when no overconsumption setting was supplied */
    public function __construct(
        public int $productId,
        public Quantity $planned,
        public Quantity $actual,
        public Quantity $variance,
        public ?bool $exceedsThreshold,
    ) {}
}
