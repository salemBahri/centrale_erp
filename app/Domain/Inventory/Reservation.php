<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Inventory\Exceptions\InvalidReservation;
use App\Domain\Inventory\Exceptions\ReservationExceeded;
use App\Domain\Shared\Quantity\Quantity;

/**
 * remaining = reserved - consumed - released. Example: reserve 12, consume
 * 10 -> 2 remain reserved; at closure they are RELEASED (never scrap).
 */
final readonly class Reservation
{
    public function __construct(
        public int $ofId,
        public int $productId,
        public Quantity $reserved,
        public Quantity $consumed,
        public Quantity $released,
    ) {
        if (!$reserved->isPositive()) {
            throw InvalidReservation::because('reserved quantity must be greater than zero');
        }

        if ($consumed->isNegative() || $released->isNegative()) {
            throw InvalidReservation::because('consumed and released cannot be negative');
        }

        if ($consumed->add($released)->isGreaterThan($reserved)) {
            throw InvalidReservation::because('consumed plus released exceeds the reserved quantity');
        }
    }

    public static function create(int $ofId, int $productId, Quantity $reserved): self
    {
        $zero = Quantity::zero($reserved->unit());

        return new self($ofId, $productId, $reserved, $zero, $zero);
    }

    public function remaining(): Quantity
    {
        return $this->reserved->subtract($this->consumed)->subtract($this->released);
    }

    public function consume(Quantity $quantity): self
    {
        if (!$quantity->isPositive()) {
            throw InvalidReservation::because('consumed quantity must be greater than zero');
        }

        if ($quantity->isGreaterThan($this->remaining())) {
            throw ReservationExceeded::of($quantity, $this->remaining());
        }

        return new self($this->ofId, $this->productId, $this->reserved, $this->consumed->add($quantity), $this->released);
    }

    /** Releases whatever is still reserved. Calling it again changes nothing. */
    public function releaseRemaining(): self
    {
        return new self($this->ofId, $this->productId, $this->reserved, $this->consumed, $this->released->add($this->remaining()));
    }

    public function status(): ReservationStatus
    {
        if ($this->released->isPositive()) {
            return ReservationStatus::Released;
        }

        if ($this->consumed->equals($this->reserved)) {
            return ReservationStatus::Consumed;
        }

        if ($this->consumed->isPositive()) {
            return ReservationStatus::PartiallyConsumed;
        }

        return ReservationStatus::Active;
    }
}
