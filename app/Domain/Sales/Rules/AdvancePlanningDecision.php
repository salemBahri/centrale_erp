<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Sales\Enums\AdvancePlanningOutcome;
use App\Domain\Shared\Money\Money;

final readonly class AdvancePlanningDecision
{
    public function __construct(
        public AdvancePlanningOutcome $outcome,
        public Money $outstanding,
        public ?string $overrideActorId = null,
        public ?string $overrideReason = null,
    ) {}

    /** Value for OfWorkflow::FACT_ADVANCE_CHECK_PASSED. */
    public function allowsPlanning(): bool
    {
        return $this->outcome !== AdvancePlanningOutcome::Blocked;
    }

    public function hasWarning(): bool
    {
        return $this->outcome === AdvancePlanningOutcome::AllowedWithWarning;
    }
}
