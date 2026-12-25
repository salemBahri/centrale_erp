<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\StockLevel;

final readonly class ReservationDecision
{
    /**
     * @param list<ReservationRequest> $reservations one merged entry per product; empty when not approved
     * @param list<Shortage> $shortages
     */
    public function __construct(
        public bool $approved,
        public array $reservations,
        public array $shortages,
    ) {}

    public function assertApproved(): void
    {
        if (!$this->approved) {
            throw InsufficientStock::forShortages($this->shortages);
        }
    }

    /**
     * Returns the new levels with every reservation applied; the input array
     * is left untouched.
     *
     * @param array<int, StockLevel> $levels productId => level
     * @return array<int, StockLevel>
     */
    public function applyTo(array $levels): array
    {
        $this->assertApproved();

        foreach ($this->reservations as $request) {
            $current = $levels[$request->productId] ?? StockLevel::empty($request->quantity->unit());
            $levels[$request->productId] = $current->reserve($request->quantity);
        }

        return $levels;
    }
}
