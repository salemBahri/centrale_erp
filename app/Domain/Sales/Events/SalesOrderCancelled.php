<?php

declare(strict_types=1);

namespace App\Domain\Sales\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class SalesOrderCancelled implements DomainEvent
{
    public function __construct(
        public int $orderId,
        public bool $afterProductionStart,
        public ?string $reason,
        public ?string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
