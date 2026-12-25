<?php

declare(strict_types=1);

namespace App\Domain\Shared\Money;

use App\Domain\Shared\Decimal\Decimal;
use App\Domain\Shared\Decimal\RejectingRoundingStrategy;
use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\CurrencyMismatch;

/**
 * Amount stored as a decimal string with scale 3 (matches DECIMAL(15,3)).
 * No float is ever used. Currency conversion is an OPEN decision (O7).
 */
final readonly class Money
{
    public const SCALE = 3;

    private function __construct(
        private string $amount,
        private Currency $currency,
    ) {}

    public static function of(string $amount, Currency $currency, ?RoundingStrategy $rounding = null): self
    {
        return new self(
            Decimal::fit($amount, self::SCALE, $rounding ?? new RejectingRoundingStrategy()),
            $currency,
        );
    }

    public static function zero(Currency $currency): self
    {
        return self::of('0', $currency);
    }

    public function amount(): string
    {
        return $this->amount;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::exact(bcadd($this->amount, $other->amount, self::SCALE), $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return self::exact(bcsub($this->amount, $other->amount, self::SCALE), $this->currency);
    }

    public function negate(): self
    {
        return self::exact(bcsub('0', $this->amount, self::SCALE), $this->currency);
    }

    public function multiply(string $factor, ?RoundingStrategy $rounding = null): self
    {
        Decimal::assertValid($factor);

        $exact = bcmul($this->amount, $factor, self::SCALE + Decimal::decimalsOf($factor));

        return new self(
            Decimal::fit($exact, self::SCALE, $rounding ?? new RejectingRoundingStrategy()),
            $this->currency,
        );
    }

    public function percentage(string $percent, ?RoundingStrategy $rounding = null): self
    {
        Decimal::assertValid($percent);

        $scale = self::SCALE + Decimal::decimalsOf($percent);
        $exact = bcdiv(bcmul($this->amount, $percent, $scale), '100', $scale + 2);

        return new self(
            Decimal::fit($exact, self::SCALE, $rounding ?? new RejectingRoundingStrategy()),
            $this->currency,
        );
    }

    public function compareTo(self $other): int
    {
        $this->assertSameCurrency($other);

        return bccomp($this->amount, $other->amount, self::SCALE);
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency
            && bccomp($this->amount, $other->amount, self::SCALE) === 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) === 0;
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', self::SCALE) < 0;
    }

    public function __toString(): string
    {
        return $this->amount . ' ' . $this->currency->value;
    }

    private static function exact(string $value, Currency $currency): self
    {
        return new self(Decimal::fit($value, self::SCALE, new RejectingRoundingStrategy()), $currency);
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatch::between($this->currency, $other->currency);
        }
    }
}
