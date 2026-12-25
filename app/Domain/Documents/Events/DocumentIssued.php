<?php

declare(strict_types=1);

namespace App\Domain\Documents\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class DocumentIssued implements DomainEvent
{
    public function __construct(
        public string $documentNumber,
        public string $documentType,
        public DateTimeImmutable $occurredAt,
    ) {}
}
