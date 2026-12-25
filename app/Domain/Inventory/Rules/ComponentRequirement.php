<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Shared\Quantity\Quantity;

final readonly class ComponentRequirement
{
    public function __construct(
        public int $productId,
        public Quantity $quantity,
        public FabricOwnership $ownership,
    ) {}
}
