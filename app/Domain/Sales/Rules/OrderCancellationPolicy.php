<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Sales\Enums\SalesOrderStatus;
use App\Domain\Sales\Workflows\SalesOrderWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionContext;

/**
 * Before production starts: cancel the order and its OFs, no reason needed.
 * After it starts: the dedicated permission AND a reason are required.
 * Production counts as started if the order says so OR any OF has started
 * (the order status may lag behind). The plan is built for the whole
 * order or not at all: any refusal throws before anything is returned.
 */
final class OrderCancellationPolicy
{
    public function __construct(
        private SalesOrderWorkflow $orders = new SalesOrderWorkflow(),
        private OfWorkflow $ofWorkflow = new OfWorkflow(),
    ) {}

    /** @param list<OfCancellationInput> $ofs */
    public function plan(SalesOrderStatus $orderStatus, array $ofs, TransitionContext $context): OrderCancellationPlan
    {
        $started = $orderStatus->hasProductionStarted();

        foreach ($ofs as $of) {
            if ($of->status->hasProductionStarted()) {
                $started = true;
            }
        }

        if ($started && $orderStatus === SalesOrderStatus::Confirmed) {
            if (!$context->hasAnyPermission([Permission::ORDER_CANCEL_AFTER_START])) {
                throw PermissionDenied::forAction('cancel_order_after_start', Permission::ORDER_CANCEL_AFTER_START);
            }

            if (!$context->hasReason()) {
                throw ReasonRequired::forAction('cancel_order_after_start');
            }
        }

        $orderHistory = $this->orders->apply($orderStatus, SalesOrderStatus::Cancelled, $context);

        $cancellations = [];
        $untouched = [];

        foreach ($ofs as $of) {
            if ($of->status->isTerminal()) {
                $untouched[] = $of->ofId;

                continue;
            }

            $cancellations[] = new OfCancellation(
                $of->ofId,
                $of->status,
                $this->ofWorkflow->apply($of->status, OfStatus::Cancelled, $context),
            );
        }

        return new OrderCancellationPlan($orderHistory, $cancellations, $untouched, $started);
    }
}
