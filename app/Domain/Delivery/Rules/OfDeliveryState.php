<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;

final readonly class OfDeliveryState
{
    public function __construct(
        public string $ofNumber,
        public OfStatus $status,
        public bool $packagingCheckPassed,
        public bool $hasOpenNonConformity,
    ) {}
}
