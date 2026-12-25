<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;

/**
 * Closing an OF (or cancelling it) releases the unused reservation. Physical
 * stock does not change: the material simply becomes available again.
 * Closing again releases nothing.
 */
final class ReservationClosure
{
    public function release(StockLevel $level, Reservation $reservation): ClosureReleaseResult
    {
        $remaining = $reservation->remaining();

        if (!$remaining->isPositive()) {
            return new ClosureReleaseResult($level, $reservation, Quantity::zero($reservation->reserved->unit()));
        }

        return new ClosureReleaseResult(
            $level->releaseReservation($remaining),
            $reservation->releaseRemaining(),
            $remaining,
        );
    }
}
