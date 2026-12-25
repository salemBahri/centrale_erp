<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Exceptions\InvalidReceiptLine;
use App\Domain\Shared\Quantity\Quantity;

/**
 * Incoming quality check of one receipt line. Only the accepted quantity
 * of a DECIDED check can enter stock; a pending check enters nothing. What
 * happens to the rejected quantity (return, scrap...) is OPEN (O20).
 */
final readonly class IncomingCheckResult
{
    private function __construct(
        public Quantity $received,
        public Quantity $accepted,
        public Quantity $rejected,
        public bool $decided,
    ) {}

    public static function pending(Quantity $received): self
    {
        self::assertReceived($received);

        return new self($received, Quantity::zero($received->unit()), Quantity::zero($received->unit()), false);
    }

    public static function decided(Quantity $received, Quantity $accepted, Quantity $rejected): self
    {
        self::assertReceived($received);

        if ($accepted->isNegative() || $rejected->isNegative()) {
            throw InvalidReceiptLine::because('accepted and rejected quantities cannot be negative');
        }

        if (!$accepted->add($rejected)->equals($received)) {
            throw InvalidReceiptLine::because('accepted plus rejected must equal the received quantity');
        }

        return new self($received, $accepted, $rejected, true);
    }

    /** Quantity that may be added to physical stock. */
    public function enterableStock(): Quantity
    {
        return $this->decided ? $this->accepted : Quantity::zero($this->received->unit());
    }

    private static function assertReceived(Quantity $received): void
    {
        if (!$received->isPositive()) {
            throw InvalidReceiptLine::because('received quantity must be greater than zero');
        }
    }
}
