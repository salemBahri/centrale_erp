<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Shared\Quantity\Quantity;

/** The single movement that puts an OF's finished goods into stock: at closure only. */
final readonly class FinishedGoodsReceipt
{
    public function __construct(
        public int $ofId,
        public int $productId,
        public Quantity $quantity,
    ) {}
}
