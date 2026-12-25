<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class OrderDelivered implements DomainEvent
{
    /** @param list<int> $ofIds */
    public function __construct(
        public int $orderId,
        public array $ofIds,
        public DateTimeImmutable $occurredAt,
    ) {}
}
