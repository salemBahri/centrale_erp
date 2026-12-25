<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Delivery\Exceptions\DeliveryNotReady;
use App\Domain\Delivery\Exceptions\PartialDeliveryNotAllowed;
use App\Domain\Inventory\StockLevel;
use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Sales\Enums\SalesOrderStatus;
use App\Domain\Sales\Workflows\SalesOrderWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionContext;

/**
 * The whole order is delivered at once. Each live OF gets exactly ONE
 * finished-goods issue; nothing is received at delivery, because the goods
 * entered stock when their OF was closed. A second call after delivery
 * returns an empty plan; a half-issued order is an error.
 */
final class DeliveryPlanner
{
    public function __construct(
        private SalesOrderWorkflow $orders = new SalesOrderWorkflow(),
    ) {}

    /**
     * @param list<OfDeliveryItem> $items every OF of the order
     * @param array<int, StockLevel> $finishedGoods productId => finished-goods level
     */
    public function plan(SalesOrderStatus $orderStatus, array $items, array $finishedGoods, TransitionContext $context): DeliveryPlan
    {
        if (!$context->hasAnyPermission([Permission::ORDER_DELIVER])) {
            throw PermissionDenied::forAction('deliver_order', Permission::ORDER_DELIVER);
        }

        $live = array_values(array_filter($items, static fn (OfDeliveryItem $i): bool => $i->status !== OfStatus::Cancelled));
        $issued = count(array_filter($live, static fn (OfDeliveryItem $i): bool => $i->alreadyIssued));

        if ($live !== [] && $issued === count($live)) {
            return new DeliveryPlan(true, null, [], $finishedGoods);
        }

        if ($issued > 0) {
            throw PartialDeliveryNotAllowed::forOrder($issued, count($live));
        }

        $readiness = DeliveryReadiness::evaluate(
            $orderStatus,
            array_map(
                static fn (OfDeliveryItem $i): OfDeliveryState => new OfDeliveryState($i->ofNumber, $i->status, $i->packagingCheckPassed, $i->hasOpenNonConformity),
                $items,
            ),
        );

        if (!$readiness->isReady()) {
            throw DeliveryNotReady::because($readiness);
        }

        $history = $this->orders->apply(
            $orderStatus,
            SalesOrderStatus::Delivered,
            new TransitionContext(
                $context->permissions,
                $context->at,
                $context->actorId,
                $context->reason,
                array_merge($context->facts, [SalesOrderWorkflow::FACT_DELIVERY_READY => true]),
            ),
        );

        $levels = $finishedGoods;
        $issues = [];

        foreach ($live as $item) {
            $current = $levels[$item->productId] ?? StockLevel::empty($item->quantity->unit());
            $levels[$item->productId] = $current->consumeUnreserved($item->quantity);
            $issues[] = new FinishedGoodsIssue($item->ofId, $item->productId, $item->quantity);
        }

        return new DeliveryPlan(false, $history, $issues, $levels);
    }
}
