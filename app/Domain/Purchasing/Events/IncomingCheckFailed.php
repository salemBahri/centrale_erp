<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class IncomingCheckFailed implements DomainEvent
{
    public function __construct(
        public int $receiptId,
        public int $receiptLineId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
