<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Events;

use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Quantity\Quantity;
use DateTimeImmutable;

final readonly class ManufacturingOrderClosed implements DomainEvent
{
    public function __construct(
        public int $ofId,
        public int $orderId,
        public Quantity $quantity,
        public DateTimeImmutable $occurredAt,
    ) {}
}
