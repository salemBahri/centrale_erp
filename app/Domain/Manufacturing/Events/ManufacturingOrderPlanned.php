<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class ManufacturingOrderPlanned implements DomainEvent
{
    public function __construct(
        public int $ofId,
        public int $bomVersionId,
        public ?string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
