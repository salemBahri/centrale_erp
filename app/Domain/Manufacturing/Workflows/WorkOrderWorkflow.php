<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Workflows;

use App\Domain\Manufacturing\Enums\WorkOrderStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * PROPOSED additions to THREE: the Cancelled state (cascade from an OF
 * cancellation) and the unblock transitions with their own permission.
 */
final class WorkOrderWorkflow extends Workflow
{
    public const FACT_PREVIOUS_CHECK_PASSED = 'previous_check_passed';
    public const FACT_OF_RUNNABLE = 'of_runnable';
    public const FACT_EMPLOYEE_ASSIGNED = 'employee_assigned';
    public const FACT_WORK_CENTER_ASSIGNED = 'work_center_assigned';
    public const FACT_ACTUALS_RECORDED = 'actuals_recorded';

    public static function rules(): array
    {
        $operate = [Permission::WORKORDER_OPERATE];
        $unblock = [Permission::WORKORDER_UNBLOCK];

        return [
            // system: previous operation checked by the next operator
            new TransitionRule(S::Pending, S::Ready, [], false, [self::FACT_PREVIOUS_CHECK_PASSED]),
            // start
            new TransitionRule(S::Ready, S::InProgress, $operate, false, [
                self::FACT_OF_RUNNABLE,
                self::FACT_EMPLOYEE_ASSIGNED,
                self::FACT_WORK_CENTER_ASSIGNED,
                self::FACT_PREVIOUS_CHECK_PASSED,
            ]),
            // pause / resume
            new TransitionRule(S::InProgress, S::Paused, $operate),
            new TransitionRule(S::Paused, S::InProgress, $operate, false, [self::FACT_OF_RUNNABLE]),
            // complete
            new TransitionRule(S::InProgress, S::Done, $operate, false, [self::FACT_ACTUALS_RECORDED]),
            // block (reason mandatory)
            new TransitionRule(S::Ready, S::Blocked, $operate, true),
            new TransitionRule(S::InProgress, S::Blocked, $operate, true),
            new TransitionRule(S::Paused, S::Blocked, $operate, true),
            // unblock back to the previous state
            new TransitionRule(S::Blocked, S::Ready, $unblock, false, [self::FACT_OF_RUNNABLE]),
            new TransitionRule(S::Blocked, S::InProgress, $unblock, false, [self::FACT_OF_RUNNABLE]),
            new TransitionRule(S::Blocked, S::Paused, $unblock, false, [self::FACT_OF_RUNNABLE]),
            // system: cascade from OF cancellation
            new TransitionRule(S::Pending, S::Cancelled),
            new TransitionRule(S::Ready, S::Cancelled),
            new TransitionRule(S::InProgress, S::Cancelled),
            new TransitionRule(S::Paused, S::Cancelled),
            new TransitionRule(S::Blocked, S::Cancelled),
        ];
    }
}
