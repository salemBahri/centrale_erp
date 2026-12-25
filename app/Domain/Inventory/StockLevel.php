<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\Exceptions\InvalidStockLevel;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;

/**
 * Physical, reserved and available are three different numbers:
 * available = physical - reserved. Every operation returns a new level;
 * the invariant 0 <= reserved <= physical always holds.
 */
final readonly class StockLevel
{
    public function __construct(
        public Quantity $physical,
        public Quantity $reserved,
    ) {
        if ($physical->isNegative() || $reserved->isNegative() || $reserved->isGreaterThan($physical)) {
            throw InvalidStockLevel::of($physical, $reserved);
        }
    }

    public static function empty(Unit $unit): self
    {
        return new self(Quantity::zero($unit), Quantity::zero($unit));
    }

    public function available(): Quantity
    {
        return $this->physical->subtract($this->reserved);
    }

    public function receive(Quantity $quantity): self
    {
        $this->assertPositive($quantity);

        return new self($this->physical->add($quantity), $this->reserved);
    }

    public function reserve(Quantity $quantity): self
    {
        $this->assertPositive($quantity);

        if ($quantity->isGreaterThan($this->available())) {
            throw InsufficientStock::of($quantity, $this->available());
        }

        return new self($this->physical, $this->reserved->add($quantity));
    }

    public function releaseReservation(Quantity $quantity): self
    {
        $this->assertPositive($quantity);
        $this->assertWithinReserved($quantity);

        return new self($this->physical, $this->reserved->subtract($quantity));
    }

    /** Consumption under a reservation lowers physical AND reserved. */
    public function consumeReserved(Quantity $quantity): self
    {
        $this->assertPositive($quantity);
        $this->assertWithinReserved($quantity);

        return new self($this->physical->subtract($quantity), $this->reserved->subtract($quantity));
    }

    /** Consumption of stock that was not reserved lowers physical only. */
    public function consumeUnreserved(Quantity $quantity): self
    {
        $this->assertPositive($quantity);

        if ($quantity->isGreaterThan($this->available())) {
            throw InsufficientStock::of($quantity, $this->available());
        }

        return new self($this->physical->subtract($quantity), $this->reserved);
    }

    private function assertPositive(Quantity $quantity): void
    {
        if (!$quantity->isPositive()) {
            throw InvalidStockMovement::nonPositive($quantity);
        }
    }

    private function assertWithinReserved(Quantity $quantity): void
    {
        if ($quantity->isGreaterThan($this->reserved)) {
            throw InvalidStockMovement::exceedsReserved($quantity, $this->reserved);
        }
    }
}
