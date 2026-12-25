<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Costing;

use App\Domain\Costing\CostBreakdown;
use App\Domain\Costing\CostCalculator;
use App\Domain\Costing\CostVariance;
use App\Domain\Costing\CostVisibility;
use App\Domain\Costing\Exceptions\MissingUnitCost;
use App\Domain\Costing\TimedOperation;
use App\Domain\Inventory\Enums\FabricOwnership as Owner;
use App\Domain\Inventory\Rules\ComponentRequirement;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Shared\Support\HalfUpRounding;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class CostCalculatorTest extends TestCase
{
    use WorkflowTestHelpers;

    private function tnd(string $a): Money
    {
        return Money::of($a, Currency::TND);
    }

    private function comp(int $product, string $qty, Owner $owner = Owner::Company): ComponentRequirement
    {
        return new ComponentRequirement($product, Quantity::of($qty, new Unit('m')), $owner);
    }

    private function op(string $key, int $minutes, string $rate): TimedOperation
    {
        return new TimedOperation($key, $minutes, $this->tnd($rate));
    }

    public function test_material_cost_is_quantity_times_unit_cost(): void
    {
        $lines = (new CostCalculator())->materialLines([$this->comp(1, '12')], [1 => $this->tnd('8.5')], Currency::TND);

        $this->assertCount(1, $lines);
        $this->assertSame('102.000', $lines[0]->cost->amount());
        $this->assertSame('12.0000', $lines[0]->quantity->value());
    }

    public function test_an_inexact_cost_needs_a_rounding_rule(): void
    {
        $calc = new CostCalculator();
        $components = [$this->comp(1, '2.3333')];
        $costs = [1 => $this->tnd('8.123')];

        $this->assertDomainError(RoundingRequired::CODE, fn () => $calc->materialLines($components, $costs, Currency::TND));
        $this->assertSame('18.953', $calc->materialLines($components, $costs, Currency::TND, new HalfUpRounding())[0]->cost->amount());
    }

    public function test_the_same_product_is_costed_once_on_its_total_quantity(): void
    {
        $lines = (new CostCalculator())->materialLines([$this->comp(1, '5'), $this->comp(1, '7')], [1 => $this->tnd('2')], Currency::TND);

        $this->assertCount(1, $lines);
        $this->assertSame('12.0000', $lines[0]->quantity->value());
        $this->assertSame('24.000', $lines[0]->cost->amount());
    }

    public function test_customer_fabric_is_never_costed(): void
    {
        $lines = (new CostCalculator())->materialLines(
            [$this->comp(1, '6'), $this->comp(2, '8', Owner::Customer)],
            [1 => $this->tnd('10')],
            Currency::TND,
        );

        $this->assertSame([1], array_map(fn ($l) => $l->productId, $lines));
    }

    public function test_a_missing_unit_cost_is_refused_not_assumed_zero(): void
    {
        $this->assertDomainError(MissingUnitCost::CODE, fn () => (new CostCalculator())->materialLines([$this->comp(1, '1')], [], Currency::TND));
    }

    public function test_unit_costs_must_use_the_cost_currency(): void
    {
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => (new CostCalculator())->materialLines([$this->comp(1, '1')], [1 => Money::of('5', Currency::EUR)], Currency::TND));
    }

    public function test_time_cost_is_minutes_over_sixty_times_the_hourly_rate(): void
    {
        $lines = (new CostCalculator())->timeLines([$this->op('cut', 120, '15'), $this->op('sew', 90, '12'), $this->op('pad', 45, '10'), $this->op('idle', 0, '15')], Currency::TND);

        $this->assertSame(['30.000', '18.000', '7.500', '0.000'], array_map(fn ($l) => $l->cost->amount(), $lines));
    }

    public function test_an_inexact_time_cost_needs_a_rounding_rule(): void
    {
        $calc = new CostCalculator();

        $this->assertDomainError(RoundingRequired::CODE, fn () => $calc->timeLines([$this->op('x', 1, '1')], Currency::TND));
        $this->assertSame('0.017', $calc->timeLines([$this->op('x', 1, '1')], Currency::TND, new HalfUpRounding())[0]->cost->amount());
    }

    public function test_time_inputs_are_validated(): void
    {
        $calc = new CostCalculator();

        $this->assertDomainError(CurrencyMismatch::CODE, fn () => $calc->timeLines([new TimedOperation('x', 10, Money::of('15', Currency::EUR))], Currency::TND));

        $this->expectException(InvalidArgumentException::class);
        $calc->timeLines([$this->op('x', -1, '15')], Currency::TND);
    }

    public function test_the_breakdown_adds_materials_time_and_subcontract(): void
    {
        $b = (new CostCalculator())->breakdown([$this->comp(1, '12')], [1 => $this->tnd('8.5')], [$this->op('cut', 120, '15')], Currency::TND, $this->tnd('20'));

        $this->assertSame('102.000', $b->materials()->amount());
        $this->assertSame('30.000', $b->labor()->amount());
        $this->assertSame('20.000', $b->subcontract->amount());
        $this->assertSame('152.000', $b->total()->amount());
    }

    public function test_subcontract_is_zero_unless_supplied_and_must_share_the_currency(): void
    {
        $calc = new CostCalculator();

        $this->assertTrue($calc->breakdown([], [], [], Currency::TND)->subcontract->isZero());
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => $calc->breakdown([], [], [], Currency::TND, Money::of('1', Currency::EUR)));
    }

    public function test_planned_vs_actual_when_12_are_reserved_and_10_consumed(): void
    {
        $calc = new CostCalculator();
        $unitCosts = [1 => $this->tnd('8.5')];

        $planned = $calc->breakdown([$this->comp(1, '12')], $unitCosts, [$this->op('cut', 120, '15')], Currency::TND);
        $actual = $calc->breakdown([$this->comp(1, '10')], $unitCosts, [$this->op('cut', 130, '15')], Currency::TND);
        $variance = CostVariance::between($planned, $actual);

        $this->assertSame('132.000', $planned->total()->amount());
        $this->assertSame('117.500', $actual->total()->amount());
        $this->assertSame('-17.000', $variance->materials->amount());
        $this->assertSame('2.500', $variance->labor->amount());
        $this->assertSame('0.000', $variance->subcontract->amount());
        $this->assertSame('-14.500', $variance->total->amount());
    }

    public function test_an_order_cost_is_the_sum_of_its_of_costs(): void
    {
        $calc = new CostCalculator();
        $one = $calc->breakdown([$this->comp(1, '12')], [1 => $this->tnd('8.5')], [$this->op('cut', 120, '15')], Currency::TND);
        $two = $calc->breakdown([$this->comp(2, '4')], [2 => $this->tnd('5')], [$this->op('sew', 60, '12')], Currency::TND, $this->tnd('10'));

        $order = CostBreakdown::combine(Currency::TND, [$one, $two]);

        $this->assertSame('122.000', $order->materials()->amount());
        $this->assertSame('42.000', $order->labor()->amount());
        $this->assertSame('10.000', $order->subcontract->amount());
        $this->assertSame('174.000', $order->total()->amount());
        $this->assertDomainError(CurrencyMismatch::CODE, fn () => CostBreakdown::combine(Currency::EUR, [$one]));
    }

    public function test_costs_are_visible_only_with_the_costs_permission(): void
    {
        $this->assertTrue(CostVisibility::canView([Permission::COSTS_VIEW]));
        $this->assertFalse(CostVisibility::canView([]));
        $this->assertFalse(CostVisibility::canView([Permission::OF_PLAN, Permission::STOCK_CORRECT]));

        CostVisibility::assertCanView([Permission::COSTS_VIEW]);
        $this->addToAssertionCount(1);

        $this->assertDomainError(PermissionDenied::CODE, fn () => CostVisibility::assertCanView([Permission::OF_PLAN]));
    }
}
