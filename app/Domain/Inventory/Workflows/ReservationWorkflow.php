<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Workflows;

use App\Domain\Inventory\Enums\ReservationStatus as S;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * Every transition is system-driven (planning, consumption, OF closure or
 * cancellation). Released stock is never scrap: that is enforced in Batch D.
 */
final class ReservationWorkflow extends Workflow
{
    public const FACT_HAS_CONSUMPTION = 'has_consumption';
    public const FACT_FULLY_CONSUMED = 'fully_consumed';

    public static function rules(): array
    {
        return [
            new TransitionRule(S::Active, S::PartiallyConsumed, [], false, [self::FACT_HAS_CONSUMPTION]),
            new TransitionRule(S::Active, S::Consumed, [], false, [self::FACT_FULLY_CONSUMED]),
            new TransitionRule(S::PartiallyConsumed, S::Consumed, [], false, [self::FACT_FULLY_CONSUMED]),
            new TransitionRule(S::Active, S::Released),
            new TransitionRule(S::PartiallyConsumed, S::Released),
        ];
    }
}
