<?php

declare(strict_types=1);

namespace App\Domain\Quality\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class NonConformityOpened implements DomainEvent
{
    public function __construct(
        public int $nonConformityId,
        public int $ofId,
        public string $reporterId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
