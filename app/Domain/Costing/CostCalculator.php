<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Costing\Exceptions\MissingUnitCost;
use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Inventory\Rules\ComponentRequirement;
use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use App\Domain\Shared\Quantity\Quantity;
use InvalidArgumentException;

/**
 * Pure functions. The same method gives the PLANNED cost (BOM quantities,
 * routing minutes) or the ACTUAL cost (consumed quantities, recorded
 * minutes): only the inputs differ. Unit costs and hourly rates are
 * inputs, never guessed. Customer-owned fabric is never costed. Any result
 * that needs rounding requires an injected RoundingStrategy (O6).
 */
final class CostCalculator
{
    /**
     * @param list<ComponentRequirement> $components
     * @param array<int, Money> $unitCosts productId => cost per base unit
     * @param list<TimedOperation> $operations
     */
    public function breakdown(
        array $components,
        array $unitCosts,
        array $operations,
        Currency $currency,
        ?Money $subcontract = null,
        ?RoundingStrategy $rounding = null,
    ): CostBreakdown {
        return new CostBreakdown(
            $currency,
            $this->materialLines($components, $unitCosts, $currency, $rounding),
            $this->timeLines($operations, $currency, $rounding),
            $subcontract ?? Money::zero($currency),
        );
    }

    /**
     * @param list<ComponentRequirement> $components
     * @param array<int, Money> $unitCosts
     * @return list<MaterialCostLine>
     */
    public function materialLines(array $components, array $unitCosts, Currency $currency, ?RoundingStrategy $rounding = null): array
    {
        /** @var array<int, Quantity> $totals */
        $totals = [];
        $order = [];

        foreach ($components as $component) {
            if ($component->ownership === FabricOwnership::Customer) {
                continue;
            }

            if (isset($totals[$component->productId])) {
                $totals[$component->productId] = $totals[$component->productId]->add($component->quantity);
            } else {
                $totals[$component->productId] = $component->quantity;
                $order[] = $component->productId;
            }
        }

        $lines = [];

        foreach ($order as $productId) {
            $unitCost = $unitCosts[$productId] ?? throw MissingUnitCost::forProduct($productId);

            if ($unitCost->currency() !== $currency) {
                throw CurrencyMismatch::between($unitCost->currency(), $currency);
            }

            $quantity = $totals[$productId];
            $cost = Money::of(bcmul($unitCost->amount(), $quantity->value(), Money::SCALE + Quantity::SCALE), $currency, $rounding);
            $lines[] = new MaterialCostLine($productId, $quantity, $unitCost, $cost);
        }

        return $lines;
    }

    /**
     * @param list<TimedOperation> $operations
     * @return list<TimeCostLine>
     */
    public function timeLines(array $operations, Currency $currency, ?RoundingStrategy $rounding = null): array
    {
        $lines = [];

        foreach ($operations as $operation) {
            if ($operation->minutes < 0) {
                throw new InvalidArgumentException('Minutes cannot be negative.');
            }

            if ($operation->hourlyRate->currency() !== $currency) {
                throw CurrencyMismatch::between($operation->hourlyRate->currency(), $currency);
            }

            $perHour = bcmul($operation->hourlyRate->amount(), (string) $operation->minutes, Money::SCALE);
            $cost = Money::of(bcdiv($perHour, '60', 12), $currency, $rounding);
            $lines[] = new TimeCostLine($operation->key, $operation->minutes, $operation->hourlyRate, $cost);
        }

        return $lines;
    }
}
