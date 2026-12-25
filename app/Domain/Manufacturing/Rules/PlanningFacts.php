<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Inventory\Rules\ReservationDecision;
use App\Domain\Manufacturing\Enums\BomVersionStatus;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Sales\Rules\AdvancePlanningDecision;

/**
 * Builds the guard facts of Confirmed -> Planned from the individual rules.
 * The fabric confirmation by the stock manager is passed in as a boolean
 * for now: how it is recorded belongs to the persistence phase.
 */
final class PlanningFacts
{
    /** @return array<string, bool> */
    public static function build(
        BomVersionStatus $bomStatus,
        ReservationDecision $reservation,
        bool $fabricConfirmed,
        AdvancePlanningDecision $advance,
    ): array {
        return [
            OfWorkflow::FACT_BOM_VERSION_APPROVED => $bomStatus->isUsableForPlanning(),
            OfWorkflow::FACT_ALL_COMPONENTS_AVAILABLE => $reservation->approved,
            OfWorkflow::FACT_FABRIC_CONFIRMED => $fabricConfirmed,
            OfWorkflow::FACT_ADVANCE_CHECK_PASSED => $advance->allowsPlanning(),
        ];
    }
}
