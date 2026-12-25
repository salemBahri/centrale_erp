<?php

declare(strict_types=1);

namespace App\Domain\Sales\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class SalesOrderConfirmed implements DomainEvent
{
    public function __construct(
        public int $orderId,
        public int $quoteId,
        public ?string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
