<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Inventory\Rules\ClosureReleaseResult;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\StateMachine\HistoryEntry;

final readonly class ClosurePlan
{
    /**
     * @param list<ClosureReleaseResult> $releases
     * @param array<int, StockLevel> $rawLevels
     */
    public function __construct(
        public bool $alreadyClosed,
        public ?HistoryEntry $history,
        public array $releases,
        public array $rawLevels,
        public ?FinishedGoodsReceipt $finishedGoodsReceipt,
        public StockLevel $finishedGoodsLevel,
        public VarianceReport $variance,
    ) {}
}
