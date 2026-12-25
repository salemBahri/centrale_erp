<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Events;

use App\Domain\Inventory\Enums\OverconsumptionOutcome;
use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Quantity\Quantity;
use DateTimeImmutable;

final readonly class OverconsumptionDetected implements DomainEvent
{
    public function __construct(
        public int $ofId,
        public int $productId,
        public Quantity $excess,
        public OverconsumptionOutcome $outcome,
        public DateTimeImmutable $occurredAt,
    ) {}
}
