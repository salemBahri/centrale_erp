<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Sales\Exceptions\InvalidPricing;
use App\Domain\Sales\Rules\ManualPricing;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ManualPricingTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_the_price_and_margin_are_kept_exactly_as_typed(): void
    {
        $p = new ManualPricing(Money::of('1250', Currency::TND), Money::of('310.5', Currency::TND));

        $this->assertSame('1250.000', $p->sellingPrice->amount());
        $this->assertSame('310.500', $p->margin->amount());
    }

    public function test_a_zero_price_and_a_negative_margin_are_allowed(): void
    {
        $p = new ManualPricing(Money::zero(Currency::TND), Money::of('-50', Currency::TND));

        $this->assertTrue($p->sellingPrice->isZero());
        $this->assertTrue($p->margin->isNegative());
    }

    public function test_a_negative_price_is_refused(): void
    {
        $this->assertDomainError(InvalidPricing::CODE, fn () => new ManualPricing(Money::of('-1', Currency::TND), Money::zero(Currency::TND)));
    }

    public function test_price_and_margin_share_a_currency(): void
    {
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => new ManualPricing(Money::of('10', Currency::TND), Money::of('1', Currency::EUR)));
    }
}
