<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Shared\Quantity\Quantity;

final readonly class OfDeliveryItem
{
    public function __construct(
        public int $ofId,
        public string $ofNumber,
        public OfStatus $status,
        public int $productId,
        public Quantity $quantity,
        public bool $packagingCheckPassed,
        public bool $hasOpenNonConformity,
        public bool $alreadyIssued,
    ) {}
}
