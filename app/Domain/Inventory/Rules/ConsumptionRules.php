<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;

/**
 * Consumption lowers physical stock and the reservation by the same amount.
 * Whatever exceeds the reservation is taken from free stock (physical
 * only). Whether that overconsumption is acceptable is decided BEFORE by
 * OverconsumptionEvaluator; this class only applies the arithmetic and
 * refuses when the free stock cannot cover it.
 */
final class ConsumptionRules
{
    public function consume(StockLevel $level, Reservation $reservation, Quantity $quantity): ConsumptionResult
    {
        if (!$quantity->isPositive()) {
            throw InvalidStockMovement::nonPositive($quantity);
        }

        $remaining = $reservation->remaining();
        $fromReservation = $quantity->isGreaterThan($remaining) ? $remaining : $quantity;
        $beyond = $quantity->subtract($fromReservation);

        $newLevel = $level;
        $newReservation = $reservation;

        if ($fromReservation->isPositive()) {
            $newLevel = $newLevel->consumeReserved($fromReservation);
            $newReservation = $newReservation->consume($fromReservation);
        }

        if ($beyond->isPositive()) {
            $newLevel = $newLevel->consumeUnreserved($beyond);
        }

        return new ConsumptionResult($newLevel, $newReservation, $fromReservation, $beyond);
    }
}
