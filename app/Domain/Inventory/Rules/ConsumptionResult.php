<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;

final readonly class ConsumptionResult
{
    public function __construct(
        public StockLevel $level,
        public Reservation $reservation,
        public Quantity $fromReservation,
        public Quantity $beyondReservation,
    ) {}
}
