<?php

declare(strict_types=1);

namespace App\Domain\Sales\Workflows;

use App\Domain\Sales\Enums\SalesOrderStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * The order is created already Confirmed (creation is not a transition).
 * Who may cancel after production start is OPEN (O12): the permission
 * name is fixed here, the role mapping is decided later.
 */
final class SalesOrderWorkflow extends Workflow
{
    public const FACT_ANY_OF_STARTED = 'any_of_started';
    public const FACT_DELIVERY_READY = 'delivery_ready';

    public static function rules(): array
    {
        return [
            // system: first OF started
            new TransitionRule(S::Confirmed, S::InProduction, [], false, [self::FACT_ANY_OF_STARTED]),
            // system: derived readiness reached
            new TransitionRule(S::InProduction, S::ReadyForDelivery, [], false, [self::FACT_DELIVERY_READY]),
            new TransitionRule(S::ReadyForDelivery, S::Delivered, [Permission::ORDER_DELIVER], false, [self::FACT_DELIVERY_READY]),
            // The after-start permission is a superset: when production already started
            // but this status lags behind, the dedicated permission can still cancel.
            new TransitionRule(S::Confirmed, S::Cancelled, [Permission::ORDER_CANCEL, Permission::ORDER_CANCEL_AFTER_START]),
            new TransitionRule(S::InProduction, S::Cancelled, [Permission::ORDER_CANCEL_AFTER_START], true),
            new TransitionRule(S::ReadyForDelivery, S::Cancelled, [Permission::ORDER_CANCEL_AFTER_START], true),
        ];
    }
}
