<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Shared\Quantity\Quantity;

final readonly class OfClosureInput
{
    /**
     * @param array<int, Quantity> $plannedMaterials productId => planned total
     * @param array<int, Quantity> $actualMaterials  productId => actual consumed total
     */
    public function __construct(
        public int $ofId,
        public int $productId,
        public Quantity $quantity,
        public OfStatus $status,
        public bool $packagingCheckPassed,
        public bool $hasOpenNonConformity,
        public array $plannedMaterials = [],
        public array $actualMaterials = [],
        public int $plannedMinutes = 0,
        public int $actualMinutes = 0,
    ) {}
}
