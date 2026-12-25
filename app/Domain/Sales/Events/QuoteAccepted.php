<?php

declare(strict_types=1);

namespace App\Domain\Sales\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class QuoteAccepted implements DomainEvent
{
    public function __construct(
        public int $quoteId,
        public ?string $actorId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
