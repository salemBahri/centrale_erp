<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class ManufacturingOrderCreated implements DomainEvent
{
    public function __construct(
        public int $ofId,
        public int $orderId,
        public int $orderLineId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
