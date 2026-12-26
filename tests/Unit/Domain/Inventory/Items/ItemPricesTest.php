<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Inventory\Items\ItemPrices;
use App\Domain\Shared\Exceptions\InvalidDecimal;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Money\Currency;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ItemPricesTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_prices_are_kept_with_three_decimals_in_the_company_currency(): void
    {
        $prices = ItemPrices::of('25.5', '10');

        $this->assertSame('25.500', $prices->salePrice->amount());
        $this->assertSame('10.000', $prices->standardCost->amount());
        $this->assertSame(Currency::TND, $prices->salePrice->currency());
    }

    public function test_a_price_can_be_unknown(): void
    {
        foreach ([null, '', '   '] as $unknown) {
            $prices = ItemPrices::of($unknown, $unknown);

            $this->assertNull($prices->salePrice);
            $this->assertNull($prices->standardCost);
        }
    }

    public function test_each_price_is_independent_of_the_other(): void
    {
        $prices = ItemPrices::of(null, '4.250');

        $this->assertNull($prices->salePrice);
        $this->assertSame('4.250', $prices->standardCost->amount());
    }

    public function test_zero_is_a_valid_price(): void
    {
        $this->assertTrue(ItemPrices::of('0', '0.000')->salePrice->isZero());
    }

    public function test_a_negative_price_is_refused_and_names_the_field(): void
    {
        try {
            ItemPrices::of('-1', '5');
            $this->fail('Expected a refusal.');
        } catch (InvalidItem $e) {
            $this->assertSame('sale_price', $e->context()['field']);
        }

        try {
            ItemPrices::of('5', '-0.001');
            $this->fail('Expected a refusal.');
        } catch (InvalidItem $e) {
            $this->assertSame('standard_cost', $e->context()['field']);
        }
    }

    public function test_more_than_three_decimals_are_refused_not_rounded(): void
    {
        $this->expectException(RoundingRequired::class);

        ItemPrices::of('1.2345', null);
    }

    public function test_text_that_is_not_a_number_is_refused(): void
    {
        $this->expectException(InvalidDecimal::class);

        ItemPrices::of('abc', null);
    }
}
