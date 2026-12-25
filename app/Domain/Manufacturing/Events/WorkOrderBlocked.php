<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class WorkOrderBlocked implements DomainEvent
{
    public function __construct(
        public int $workOrderId,
        public int $ofId,
        public string $reason,
        public ?string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
