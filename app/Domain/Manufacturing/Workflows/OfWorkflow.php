<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Workflows;

use App\Domain\Manufacturing\Enums\OfStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * Blocked is a real state; the caller stores the previous state and unblocks
 * back to it (InProgress or Completed). Closing twice is not a transition:
 * idempotency is handled by the closure guard (Batch E).
 */
final class OfWorkflow extends Workflow
{
    public const FACT_BOM_VERSION_APPROVED = 'bom_version_approved';
    public const FACT_ALL_COMPONENTS_AVAILABLE = 'all_components_available';
    public const FACT_FABRIC_CONFIRMED = 'fabric_confirmed';
    public const FACT_ADVANCE_CHECK_PASSED = 'advance_check_passed';
    public const FACT_ALL_WORK_ORDERS_DONE = 'all_work_orders_done';
    public const FACT_NO_OPEN_BLOCK_PERIODS = 'no_open_block_periods';
    public const FACT_NO_OPEN_NONCONFORMITY = 'no_open_nonconformity';
    public const FACT_PACKAGING_CHECK_PASSED = 'packaging_check_passed';

    public static function rules(): array
    {
        // The after-start permission is a superset: when an order is cancelled after
        // production started, its not-yet-started OFs are cancelled with it.
        $cancelBefore = [Permission::ORDER_CANCEL, Permission::OF_CANCEL, Permission::ORDER_CANCEL_AFTER_START];
        $cancelAfter = [Permission::ORDER_CANCEL_AFTER_START];
        $block = [Permission::NC_OPEN, Permission::WORKORDER_OPERATE];

        return [
            // system: created when the order is confirmed
            new TransitionRule(S::Draft, S::Confirmed),
            new TransitionRule(S::Confirmed, S::Planned, [Permission::OF_PLAN], false, [
                self::FACT_BOM_VERSION_APPROVED,
                self::FACT_ALL_COMPONENTS_AVAILABLE,
                self::FACT_FABRIC_CONFIRMED,
                self::FACT_ADVANCE_CHECK_PASSED,
            ]),
            // system: first work order started
            new TransitionRule(S::Planned, S::InProgress),
            new TransitionRule(S::InProgress, S::Blocked, $block, true),
            new TransitionRule(S::Completed, S::Blocked, $block, true),
            // system: last open block period closed
            new TransitionRule(S::Blocked, S::InProgress, [], false, [self::FACT_NO_OPEN_BLOCK_PERIODS]),
            new TransitionRule(S::Blocked, S::Completed, [], false, [self::FACT_NO_OPEN_BLOCK_PERIODS]),
            // system: every work order done
            new TransitionRule(S::InProgress, S::Completed, [], false, [self::FACT_ALL_WORK_ORDERS_DONE]),
            new TransitionRule(S::Completed, S::Closed, [Permission::OF_CLOSE], false, [
                self::FACT_NO_OPEN_NONCONFORMITY,
                self::FACT_PACKAGING_CHECK_PASSED,
            ]),
            new TransitionRule(S::Confirmed, S::Cancelled, $cancelBefore),
            new TransitionRule(S::Planned, S::Cancelled, $cancelBefore),
            new TransitionRule(S::InProgress, S::Cancelled, $cancelAfter, true),
            new TransitionRule(S::Blocked, S::Cancelled, $cancelAfter, true),
            new TransitionRule(S::Completed, S::Cancelled, $cancelAfter, true),
        ];
    }
}
