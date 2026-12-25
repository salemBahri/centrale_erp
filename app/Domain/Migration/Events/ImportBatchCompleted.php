<?php

declare(strict_types=1);

namespace App\Domain\Migration\Events;

use App\Domain\Shared\Events\DomainEvent;
use DateTimeImmutable;

final readonly class ImportBatchCompleted implements DomainEvent
{
    public function __construct(
        public int $batchId,
        public string $entity,
        public int $imported,
        public int $skipped,
        public DateTimeImmutable $occurredAt,
    ) {}
}
