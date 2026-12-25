<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\StateMachine\HistoryEntry;

final readonly class DeliveryPlan
{
    /**
     * @param list<FinishedGoodsIssue> $issues
     * @param array<int, StockLevel> $finishedGoodsLevels
     */
    public function __construct(
        public bool $alreadyDelivered,
        public ?HistoryEntry $history,
        public array $issues,
        public array $finishedGoodsLevels,
    ) {}
}
