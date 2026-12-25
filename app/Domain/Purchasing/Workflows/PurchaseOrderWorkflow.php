<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Workflows;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus as S;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionRule;
use App\Domain\Shared\StateMachine\Workflow;

/**
 * The supplier is chosen by the user (CONFIRMED). Reasons on cancelling a
 * sent order and on closing a partly received one are PROPOSED.
 */
final class PurchaseOrderWorkflow extends Workflow
{
    public const FACT_SUPPLIER_SELECTED = 'supplier_selected';
    public const FACT_HAS_LINES = 'has_lines';
    public const FACT_SOME_RECEIVED = 'some_received';
    public const FACT_ALL_LINES_RECEIVED = 'all_lines_received';

    public static function rules(): array
    {
        $manage = [Permission::PO_MANAGE];
        $receive = [Permission::RECEIPT_RECORD];

        return [
            new TransitionRule(S::Draft, S::Sent, $manage, false, [self::FACT_SUPPLIER_SELECTED, self::FACT_HAS_LINES]),
            new TransitionRule(S::Draft, S::Cancelled, $manage),
            new TransitionRule(S::Sent, S::Cancelled, $manage, true),
            new TransitionRule(S::Sent, S::PartiallyReceived, $receive, false, [self::FACT_SOME_RECEIVED]),
            new TransitionRule(S::Sent, S::Received, $receive, false, [self::FACT_ALL_LINES_RECEIVED]),
            new TransitionRule(S::PartiallyReceived, S::Received, $receive, false, [self::FACT_ALL_LINES_RECEIVED]),
            new TransitionRule(S::Received, S::Closed, $manage),
            new TransitionRule(S::PartiallyReceived, S::Closed, $manage, true),
        ];
    }
}
