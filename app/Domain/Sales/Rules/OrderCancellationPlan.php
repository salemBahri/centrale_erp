<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Shared\StateMachine\HistoryEntry;

final readonly class OrderCancellationPlan
{
    /**
     * @param list<OfCancellation> $ofCancellations
     * @param list<int> $untouchedOfIds OFs already Closed or Cancelled; they stay as they are
     */
    public function __construct(
        public HistoryEntry $order,
        public array $ofCancellations,
        public array $untouchedOfIds,
        public bool $afterProductionStart,
    ) {}
}
