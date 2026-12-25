<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Quantity\Quantity;
use DateTimeImmutable;

final readonly class StockAdjusted implements DomainEvent
{
    public function __construct(
        public int $productId,
        public Quantity $delta,
        public string $reason,
        public string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
