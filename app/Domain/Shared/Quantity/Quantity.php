<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Decimal\Decimal;
use App\Domain\Shared\Decimal\RejectingRoundingStrategy;
use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\UnitMismatch;

/**
 * Signed quantity with fixed scale 4 (matches DECIMAL(15,4)).
 * Whether a negative quantity is acceptable is decided by the rules
 * that use it, not here.
 */
final readonly class Quantity
{
    public const SCALE = 4;

    private function __construct(
        private string $value,
        private Unit $unit,
    ) {}

    public static function of(string $value, Unit $unit, ?RoundingStrategy $rounding = null): self
    {
        return new self(
            Decimal::fit($value, self::SCALE, $rounding ?? new RejectingRoundingStrategy()),
            $unit,
        );
    }

    public static function zero(Unit $unit): self
    {
        return self::of('0', $unit);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function unit(): Unit
    {
        return $this->unit;
    }

    public function add(self $other): self
    {
        $this->assertSameUnit($other);

        return self::exact(bcadd($this->value, $other->value, self::SCALE), $this->unit);
    }

    public function subtract(self $other): self
    {
        $this->assertSameUnit($other);

        return self::exact(bcsub($this->value, $other->value, self::SCALE), $this->unit);
    }

    public function multiply(string $factor, ?RoundingStrategy $rounding = null): self
    {
        Decimal::assertValid($factor);

        $exact = bcmul($this->value, $factor, self::SCALE + Decimal::decimalsOf($factor));

        return new self(
            Decimal::fit($exact, self::SCALE, $rounding ?? new RejectingRoundingStrategy()),
            $this->unit,
        );
    }

    public function compareTo(self $other): int
    {
        $this->assertSameUnit($other);

        return bccomp($this->value, $other->value, self::SCALE);
    }

    public function equals(self $other): bool
    {
        return $this->unit->equals($other->unit)
            && bccomp($this->value, $other->value, self::SCALE) === 0;
    }

    public function isGreaterThan(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function isLessThan(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->value, '0', self::SCALE) === 0;
    }

    public function isNegative(): bool
    {
        return bccomp($this->value, '0', self::SCALE) < 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->value, '0', self::SCALE) > 0;
    }

    public function __toString(): string
    {
        return $this->value . ' ' . $this->unit->code;
    }

    private static function exact(string $value, Unit $unit): self
    {
        return new self(Decimal::fit($value, self::SCALE, new RejectingRoundingStrategy()), $unit);
    }

    private function assertSameUnit(self $other): void
    {
        if (!$this->unit->equals($other->unit)) {
            throw UnitMismatch::between($this->unit, $other->unit);
        }
    }
}
