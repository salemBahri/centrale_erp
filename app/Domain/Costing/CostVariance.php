<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Money\Money;

/** Actual minus planned: a positive amount means the OF cost more than planned. */
final readonly class CostVariance
{
    public function __construct(
        public Money $materials,
        public Money $labor,
        public Money $subcontract,
        public Money $total,
    ) {}

    public static function between(CostBreakdown $planned, CostBreakdown $actual): self
    {
        return new self(
            $actual->materials()->subtract($planned->materials()),
            $actual->labor()->subtract($planned->labor()),
            $actual->subcontract->subtract($planned->subcontract),
            $actual->total()->subtract($planned->total()),
        );
    }
}
