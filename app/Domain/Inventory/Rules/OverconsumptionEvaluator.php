<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Enums\OverconsumptionOutcome;
use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Shared\Decimal\Decimal;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;

/**
 * Compares the TOTAL actual consumption of one component with its planned
 * quantity. It is exceeded when actual > planned * (1 + percent / 100); the
 * test is done as actual*100 > planned*(100+percent) so no rounding rule is
 * needed. Exactly at the limit is still within. The threshold basis (per
 * component or per OF) is OPEN (O16): this evaluator works per component.
 */
final class OverconsumptionEvaluator
{
    public function evaluate(
        Quantity $planned,
        Quantity $actualTotal,
        OverconsumptionConfig $config,
        ?ConsumptionOverride $override = null,
    ): OverconsumptionDecision {
        $difference = $actualTotal->subtract($planned);
        $excess = $difference->isPositive() ? $difference : Quantity::zero($planned->unit());

        $decimals = Decimal::decimalsOf($config->percent);
        $scale = Quantity::SCALE + $decimals;
        $limit = bcmul($planned->value(), bcadd('100', $config->percent, $decimals), $scale);
        $actual = bcmul($actualTotal->value(), '100', $scale);

        if (bccomp($actual, $limit, $scale) <= 0) {
            return new OverconsumptionDecision(OverconsumptionOutcome::Within, $excess);
        }

        return match ($config->policy) {
            OverconsumptionPolicy::Warn => new OverconsumptionDecision(OverconsumptionOutcome::ExceededWarned, $excess),
            OverconsumptionPolicy::Block => new OverconsumptionDecision(OverconsumptionOutcome::ExceededBlocked, $excess),
            OverconsumptionPolicy::OverrideWithPermission => $this->withOverride($excess, $override),
        };
    }

    private function withOverride(Quantity $excess, ?ConsumptionOverride $override): OverconsumptionDecision
    {
        if ($override === null) {
            return new OverconsumptionDecision(OverconsumptionOutcome::ExceededBlocked, $excess);
        }

        if (!in_array(Permission::OVERRIDES_CONSUMPTION, $override->permissions, true)) {
            throw PermissionDenied::forAction('override_consumption_threshold', Permission::OVERRIDES_CONSUMPTION);
        }

        if (trim($override->reason) === '') {
            throw ReasonRequired::forAction('override_consumption_threshold');
        }

        return new OverconsumptionDecision(
            OverconsumptionOutcome::ExceededOverridden,
            $excess,
            $override->actorId,
            trim($override->reason),
        );
    }
}
