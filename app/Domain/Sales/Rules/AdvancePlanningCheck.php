<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Sales\Enums\AdvancePlanningOutcome;
use App\Domain\Sales\Enums\AdvancePlanningPolicy;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;

/**
 * Off: never checked. Warn: allowed with a warning. Block: planning is
 * refused unless the full requested advance was received, or an authorized
 * actor overrides with a mandatory reason. The override is only examined
 * when it is actually needed.
 */
final class AdvancePlanningCheck
{
    public static function evaluate(
        AdvancePlanningPolicy $policy,
        AdvanceStatus $advance,
        ?PlanningOverride $override = null,
    ): AdvancePlanningDecision {
        $outstanding = $advance->advanceOutstanding();

        if ($policy === AdvancePlanningPolicy::Off || !$advance->isRequired() || $advance->isSatisfied()) {
            return new AdvancePlanningDecision(AdvancePlanningOutcome::Allowed, $outstanding);
        }

        if ($policy === AdvancePlanningPolicy::Warn) {
            return new AdvancePlanningDecision(AdvancePlanningOutcome::AllowedWithWarning, $outstanding);
        }

        if ($override === null) {
            return new AdvancePlanningDecision(AdvancePlanningOutcome::Blocked, $outstanding);
        }

        if (!in_array(Permission::ADVANCE_PLANNING_OVERRIDE, $override->permissions, true)) {
            throw PermissionDenied::forAction('override_advance_requirement', Permission::ADVANCE_PLANNING_OVERRIDE);
        }

        if (trim($override->reason) === '') {
            throw ReasonRequired::forAction('override_advance_requirement');
        }

        return new AdvancePlanningDecision(
            AdvancePlanningOutcome::AllowedByOverride,
            $outstanding,
            $override->actorId,
            trim($override->reason),
        );
    }
}
