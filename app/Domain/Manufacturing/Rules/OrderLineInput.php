<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Sales\Enums\OrderLineKind;
use App\Domain\Shared\Quantity\Quantity;

final readonly class OrderLineInput
{
    public function __construct(
        public int $lineId,
        public OrderLineKind $kind,
        public int $productId,
        public Quantity $quantity,
    ) {}
}
