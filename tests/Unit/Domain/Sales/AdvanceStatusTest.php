<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Sales\Rules\AdvanceStatus;
use App\Domain\Sales\Rules\AdvanceTerms;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class AdvanceStatusTest extends TestCase
{
    use WorkflowTestHelpers;

    private function tnd(string $a): Money
    {
        return Money::of($a, Currency::TND);
    }

    public function test_requested_and_received_are_tracked_separately(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::percentage('30'), $this->tnd('1000'), $this->tnd('100'));

        $this->assertSame('300.000', $s->requested->amount());
        $this->assertSame('100.000', $s->received->amount());
        $this->assertTrue($s->isRequired());
        $this->assertFalse($s->isSatisfied());
        $this->assertSame('200.000', $s->advanceOutstanding()->amount());
        $this->assertSame('0.000', $s->advanceExcess()->amount());
    }

    public function test_exactly_received_is_satisfied(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::fixed($this->tnd('150')), $this->tnd('1000'), $this->tnd('150'));

        $this->assertTrue($s->isSatisfied());
        $this->assertSame('0.000', $s->advanceOutstanding()->amount());
    }

    public function test_over_receipt_is_reported_not_blocked(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::fixed($this->tnd('150')), $this->tnd('1000'), $this->tnd('200'));

        $this->assertTrue($s->isSatisfied());
        $this->assertSame('0.000', $s->advanceOutstanding()->amount());
        $this->assertSame('50.000', $s->advanceExcess()->amount());
    }

    public function test_no_advance_is_not_required_and_always_satisfied(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::none(), $this->tnd('1000'), $this->tnd('0'));

        $this->assertFalse($s->isRequired());
        $this->assertTrue($s->isSatisfied());
    }

    public function test_order_balance_is_the_total_minus_everything_received(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::percentage('30'), $this->tnd('1000'), $this->tnd('300'));

        $this->assertSame('700.000', $s->orderBalance($this->tnd('1000'))->amount());
        $this->assertSame('-100.000', $s->orderBalance($this->tnd('200'))->amount());
    }

    public function test_the_two_balances_differ(): void
    {
        $s = AdvanceStatus::of(AdvanceTerms::percentage('30'), $this->tnd('1000'), $this->tnd('100'));

        $this->assertSame('200.000', $s->advanceOutstanding()->amount());
        $this->assertSame('900.000', $s->orderBalance($this->tnd('1000'))->amount());
    }

    public function test_currencies_must_match(): void
    {
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => new AdvanceStatus($this->tnd('100'), Money::of('50', Currency::EUR)));
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => AdvanceStatus::of(AdvanceTerms::none(), $this->tnd('10'), $this->tnd('0'))->orderBalance(Money::of('10', Currency::USD)));
    }
}
