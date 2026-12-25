<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Shared\StateMachine\HistoryEntry;

/**
 * What cancelling one OF implies for stock. The unconsumed part of its
 * reservation is released (as a release, never as scrap); materials that
 * were already consumed are never returned automatically (CONFIRMED).
 */
final readonly class OfCancellation
{
    public bool $releasesUnconsumedReservation;

    public bool $returnsConsumedMaterials;

    public function __construct(
        public int $ofId,
        public OfStatus $from,
        public HistoryEntry $history,
    ) {
        $this->releasesUnconsumedReservation = true;
        $this->returnsConsumedMaterials = false;
    }
}
