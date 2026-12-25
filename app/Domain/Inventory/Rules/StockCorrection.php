<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;

/** Everything the audit trail needs: who, why, before and after. */
final readonly class StockCorrection
{
    public function __construct(
        public StockLevel $before,
        public StockLevel $after,
        public Quantity $delta,
        public string $reason,
        public string $actorId,
    ) {}
}
