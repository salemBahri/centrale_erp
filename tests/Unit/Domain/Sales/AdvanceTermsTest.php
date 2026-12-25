<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Sales\Enums\AdvanceMode;
use App\Domain\Sales\Exceptions\InvalidAdvanceTerms;
use App\Domain\Sales\Rules\AdvanceTerms;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Exceptions\InvalidDecimal;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Shared\Support\HalfUpRounding;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class AdvanceTermsTest extends TestCase
{
    use WorkflowTestHelpers;

    private function tnd(string $a): Money
    {
        return Money::of($a, Currency::TND);
    }

    public function test_none_requests_nothing(): void
    {
        $terms = AdvanceTerms::none();

        $this->assertSame(AdvanceMode::None, $terms->mode);
        $this->assertSame('0.000', $terms->requestedFor($this->tnd('1000'))->amount());
    }

    public function test_percentage_is_taken_from_the_quote_total(): void
    {
        $this->assertSame('300.000', AdvanceTerms::percentage('30')->requestedFor($this->tnd('1000'))->amount());
        $this->assertSame('25.000', AdvanceTerms::percentage('12.5')->requestedFor($this->tnd('200'))->amount());
        $this->assertSame('500.000', AdvanceTerms::percentage('100')->requestedFor($this->tnd('500'))->amount());
    }

    public function test_an_inexact_percentage_needs_a_rounding_rule(): void
    {
        $terms = AdvanceTerms::percentage('33.333');

        $this->assertDomainError(RoundingRequired::CODE, fn () => $terms->requestedFor($this->tnd('10')));
        $this->assertSame('3.333', $terms->requestedFor($this->tnd('10'), new HalfUpRounding())->amount());
    }

    public function test_fixed_amount_is_returned_as_is(): void
    {
        $terms = AdvanceTerms::fixed($this->tnd('150'));

        $this->assertSame(AdvanceMode::Fixed, $terms->mode);
        $this->assertSame('150.000', $terms->requestedFor($this->tnd('1000'))->amount());
    }

    public function test_fixed_amount_must_use_the_document_currency(): void
    {
        $terms = AdvanceTerms::fixed(Money::of('100', Currency::EUR));

        $this->assertDomainError(CurrencyMismatch::CODE, fn () => $terms->requestedFor($this->tnd('1000')));
    }

    public function test_invalid_percentages_are_rejected(): void
    {
        foreach (['0', '-5', '100.5', '101'] as $bad) {
            $this->assertDomainError(InvalidAdvanceTerms::CODE, fn () => AdvanceTerms::percentage($bad));
        }

        $this->assertDomainError(InvalidDecimal::CODE, fn () => AdvanceTerms::percentage('abc'));
    }

    public function test_invalid_fixed_amounts_are_rejected(): void
    {
        $this->assertDomainError(InvalidAdvanceTerms::CODE, fn () => AdvanceTerms::fixed($this->tnd('0')));
        $this->assertDomainError(InvalidAdvanceTerms::CODE, fn () => AdvanceTerms::fixed($this->tnd('-10')));
    }
}
