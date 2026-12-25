<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Sales\Enums\AdvanceMode;
use App\Domain\Sales\Exceptions\InvalidAdvanceTerms;
use App\Domain\Shared\Decimal\Decimal;
use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Money;
use LogicException;

/**
 * None, a percentage of the quote total, or a fixed amount (CONFIRMED).
 * No cap against the order total is enforced: not decided.
 */
final readonly class AdvanceTerms
{
    private function __construct(
        public AdvanceMode $mode,
        public ?string $percent,
        public ?Money $fixed,
    ) {}

    public static function none(): self
    {
        return new self(AdvanceMode::None, null, null);
    }

    public static function percentage(string $percent): self
    {
        Decimal::assertValid($percent);

        if (bccomp($percent, '0', 10) <= 0 || bccomp($percent, '100', 10) > 0) {
            throw InvalidAdvanceTerms::forPercent($percent);
        }

        return new self(AdvanceMode::Percentage, $percent, null);
    }

    public static function fixed(Money $amount): self
    {
        if ($amount->isZero() || $amount->isNegative()) {
            throw InvalidAdvanceTerms::forFixed((string) $amount);
        }

        return new self(AdvanceMode::Fixed, null, $amount);
    }

    public function requestedFor(Money $baseTotal, ?RoundingStrategy $rounding = null): Money
    {
        return match ($this->mode) {
            AdvanceMode::None => Money::zero($baseTotal->currency()),
            AdvanceMode::Percentage => $baseTotal->percentage((string) $this->percent, $rounding),
            AdvanceMode::Fixed => $this->fixedFor($baseTotal),
        };
    }

    private function fixedFor(Money $baseTotal): Money
    {
        $fixed = $this->fixed ?? throw new LogicException('Fixed advance terms without an amount.');

        if ($fixed->currency() !== $baseTotal->currency()) {
            throw CurrencyMismatch::between($fixed->currency(), $baseTotal->currency());
        }

        return $fixed;
    }
}
