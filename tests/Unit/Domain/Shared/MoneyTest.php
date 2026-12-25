<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Exceptions\InvalidDecimal;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Shared\Support\HalfUpRounding;

final class MoneyTest extends TestCase
{
    private function tnd(string $amount): Money
    {
        return Money::of($amount, Currency::TND);
    }

    public function test_normalizes_to_three_decimals(): void
    {
        $this->assertSame('10.000', $this->tnd('10')->amount());
        $this->assertSame('10.500', $this->tnd('10.5')->amount());
    }

    public function test_accepts_trailing_zeros_beyond_scale(): void
    {
        $this->assertSame('10.500', $this->tnd('10.5000')->amount());
    }

    public function test_rejects_invalid_strings(): void
    {
        $this->expectException(InvalidDecimal::class);

        $this->tnd('1,5');
    }

    public function test_decimal_addition_is_exact(): void
    {
        $this->assertSame('0.300', $this->tnd('0.1')->add($this->tnd('0.2'))->amount());
    }

    public function test_subtracting_to_zero_has_no_negative_zero(): void
    {
        $this->assertSame('0.000', $this->tnd('5')->subtract($this->tnd('5'))->amount());
    }

    public function test_subtract_can_go_negative_and_negate_flips_sign(): void
    {
        $result = $this->tnd('2')->subtract($this->tnd('5'));

        $this->assertSame('-3.000', $result->amount());
        $this->assertTrue($result->isNegative());
        $this->assertSame('3.000', $result->negate()->amount());
    }

    public function test_mixing_currencies_is_rejected(): void
    {
        try {
            $this->tnd('1')->add(Money::of('1', Currency::EUR));
            $this->fail('Expected CurrencyMismatch.');
        } catch (CurrencyMismatch $e) {
            $this->assertSame('CURRENCY_MISMATCH', $e->errorCode());
        }
    }

    public function test_extra_precision_requires_a_rounding_strategy(): void
    {
        try {
            $this->tnd('10.0005');
            $this->fail('Expected RoundingRequired.');
        } catch (RoundingRequired $e) {
            $this->assertSame('ROUNDING_REQUIRED', $e->errorCode());
        }
    }

    public function test_injected_strategy_rounds_half_away_from_zero(): void
    {
        $half = new HalfUpRounding();

        $this->assertSame('10.001', Money::of('10.0005', Currency::TND, $half)->amount());
        $this->assertSame('-10.001', Money::of('-10.0005', Currency::TND, $half)->amount());
    }

    public function test_a_strategy_returning_too_many_decimals_is_rejected(): void
    {
        $bad = new class implements RoundingStrategy {
            public function round(string $value, int $scale): string
            {
                return $value;
            }
        };

        $this->expectException(RoundingRequired::class);

        Money::of('10.0005', Currency::TND, $bad);
    }

    public function test_multiply_by_integer_is_exact(): void
    {
        $this->assertSame('24.690', $this->tnd('12.345')->multiply('2')->amount());
    }

    public function test_multiply_needs_rounding_when_result_exceeds_scale(): void
    {
        $this->expectException(RoundingRequired::class);

        $this->tnd('12.345')->multiply('0.5');
    }

    public function test_multiply_uses_injected_strategy(): void
    {
        $this->assertSame('6.173', $this->tnd('12.345')->multiply('0.5', new HalfUpRounding())->amount());
    }

    public function test_percentage_exact(): void
    {
        $this->assertSame('25.000', $this->tnd('200')->percentage('12.5')->amount());
        $this->assertSame('300.000', $this->tnd('1000')->percentage('30')->amount());
    }

    public function test_percentage_needs_rounding_when_inexact(): void
    {
        $this->expectException(RoundingRequired::class);

        $this->tnd('10')->percentage('33.333');
    }

    public function test_percentage_uses_injected_strategy(): void
    {
        $this->assertSame('3.333', $this->tnd('10')->percentage('33.333', new HalfUpRounding())->amount());
    }

    public function test_comparison_is_numeric_not_textual(): void
    {
        $this->assertSame(-1, $this->tnd('2')->compareTo($this->tnd('10')));
        $this->assertTrue($this->tnd('10')->equals($this->tnd('10.000')));
        $this->assertFalse($this->tnd('10')->equals(Money::of('10', Currency::EUR)));
        $this->assertTrue(Money::zero(Currency::USD)->isZero());
    }

    public function test_operations_do_not_mutate_the_original(): void
    {
        $a = $this->tnd('5');
        $a->add($this->tnd('1'));

        $this->assertSame('5.000', $a->amount());
    }

    public function test_to_string_includes_currency(): void
    {
        $this->assertSame('7.250 EUR', (string) Money::of('7.25', Currency::EUR));
    }
}
