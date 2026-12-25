<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Money;

/**
 * Requested vs received advance. Two different balances are exposed with
 * different names: advanceOutstanding() (what is still to collect on the
 * advance) and orderBalance() (order total minus everything received).
 * Over-receipt is not blocked; it is reported by advanceExcess().
 */
final readonly class AdvanceStatus
{
    public function __construct(
        public Money $requested,
        public Money $received,
    ) {
        if ($requested->currency() !== $received->currency()) {
            throw CurrencyMismatch::between($requested->currency(), $received->currency());
        }
    }

    public static function of(AdvanceTerms $terms, Money $baseTotal, Money $received, ?RoundingStrategy $rounding = null): self
    {
        return new self($terms->requestedFor($baseTotal, $rounding), $received);
    }

    public function isRequired(): bool
    {
        return !$this->requested->isZero();
    }

    public function isSatisfied(): bool
    {
        return $this->received->compareTo($this->requested) >= 0;
    }

    public function advanceOutstanding(): Money
    {
        $difference = $this->requested->subtract($this->received);

        return $difference->isNegative() ? Money::zero($this->requested->currency()) : $difference;
    }

    public function advanceExcess(): Money
    {
        $difference = $this->received->subtract($this->requested);

        return $difference->isNegative() ? Money::zero($this->requested->currency()) : $difference;
    }

    /** Signed: a negative result means more was received than the order total. */
    public function orderBalance(Money $orderTotal): Money
    {
        return $orderTotal->subtract($this->received);
    }
}
