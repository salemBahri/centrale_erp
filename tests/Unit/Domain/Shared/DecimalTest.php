<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Decimal\Decimal;
use App\Domain\Shared\Decimal\RejectingRoundingStrategy;
use App\Domain\Shared\Exceptions\InvalidDecimal;
use App\Domain\Shared\Exceptions\RoundingRequired;
use PHPUnit\Framework\TestCase;

final class DecimalTest extends TestCase
{
    public function test_counts_decimals(): void
    {
        $this->assertSame(0, Decimal::decimalsOf('12'));
        $this->assertSame(3, Decimal::decimalsOf('12.345'));
    }

    public function test_rejects_non_decimal_strings(): void
    {
        foreach (['', 'abc', '1,5', '.5', '5.', '1e3', '+5', ' 5', '1 000'] as $bad) {
            try {
                Decimal::assertValid($bad);
                $this->fail("Expected '{$bad}' to be rejected.");
            } catch (InvalidDecimal $e) {
                $this->assertSame(InvalidDecimal::CODE, $e->errorCode());
            }
        }
    }

    public function test_fit_pads_and_drops_trailing_zeros(): void
    {
        $r = new RejectingRoundingStrategy();

        $this->assertSame('5.500', Decimal::fit('5.5', 3, $r));
        $this->assertSame('5.500', Decimal::fit('5.500000', 3, $r));
    }

    public function test_fit_never_returns_negative_zero(): void
    {
        $this->assertSame('0.000', Decimal::fit('-0.000', 3, new RejectingRoundingStrategy()));
    }

    public function test_fit_refuses_to_round_without_a_strategy(): void
    {
        $this->expectException(RoundingRequired::class);

        Decimal::fit('1.0001', 3, new RejectingRoundingStrategy());
    }
}
