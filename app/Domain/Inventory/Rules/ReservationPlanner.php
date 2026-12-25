<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;

/**
 * All components available, or nothing is reserved. Requests for the same
 * product are added together before checking, so two lines of 8 m against
 * 12 m available are a shortage. The database lock that makes this atomic
 * under concurrency belongs to the persistence phase; this class decides.
 */
final class ReservationPlanner
{
    /**
     * @param list<ReservationRequest> $requests company stock only
     * @param array<int, StockLevel> $levels productId => level
     */
    public function decide(array $requests, array $levels): ReservationDecision
    {
        /** @var array<int, Quantity> $totals */
        $totals = [];
        $order = [];

        foreach ($requests as $request) {
            if (!$request->quantity->isPositive()) {
                throw InvalidStockMovement::nonPositive($request->quantity);
            }

            if (isset($totals[$request->productId])) {
                $totals[$request->productId] = $totals[$request->productId]->add($request->quantity);
            } else {
                $totals[$request->productId] = $request->quantity;
                $order[] = $request->productId;
            }
        }

        $reservations = [];
        $shortages = [];

        foreach ($order as $productId) {
            $required = $totals[$productId];
            $available = ($levels[$productId] ?? StockLevel::empty($required->unit()))->available();

            if ($required->isGreaterThan($available)) {
                $shortages[] = new Shortage($productId, $required, $available);
            } else {
                $reservations[] = new ReservationRequest($productId, $required);
            }
        }

        if ($shortages !== []) {
            return new ReservationDecision(false, [], $shortages);
        }

        return new ReservationDecision(true, $reservations, []);
    }
}
