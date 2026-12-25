<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Delivery;

use App\Domain\Delivery\Exceptions\DeliveryNotReady;
use App\Domain\Delivery\Exceptions\PartialDeliveryNotAllowed;
use App\Domain\Delivery\Rules\DeliveryPlanner;
use App\Domain\Delivery\Rules\OfDeliveryItem;
use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\StockLevel;
use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Manufacturing\Rules\OfClosure;
use App\Domain\Manufacturing\Rules\OfClosureInput;
use App\Domain\Sales\Enums\SalesOrderStatus as S;
use App\Domain\Shared\Exceptions\InvalidTransition;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class DeliveryPlannerTest extends TestCase
{
    use WorkflowTestHelpers;

    private function pcs(string $v): Quantity
    {
        return Quantity::of($v, new Unit('pcs'));
    }

    private function item(int $id, O $status = O::Closed, int $product = 500, string $qty = '1', bool $packaging = true, bool $nc = false, bool $issued = false): OfDeliveryItem
    {
        return new OfDeliveryItem($id, "OF-2027-0000{$id}", $status, $product, $this->pcs($qty), $packaging, $nc, $issued);
    }

    private function fg(string $physical, string $reserved = '0'): StockLevel
    {
        return new StockLevel($this->pcs($physical), $this->pcs($reserved));
    }

    private function deliverCtx(): \App\Domain\Shared\StateMachine\TransitionContext
    {
        return $this->ctx([Permission::ORDER_DELIVER]);
    }

    public function test_delivery_issues_each_live_of_exactly_once_and_marks_the_order_delivered(): void
    {
        $plan = (new DeliveryPlanner())->plan(
            S::ReadyForDelivery,
            [$this->item(1, O::Closed, 500, '1'), $this->item(2, O::Closed, 501, '2')],
            [500 => $this->fg('1'), 501 => $this->fg('2')],
            $this->deliverCtx(),
        );

        $this->assertFalse($plan->alreadyDelivered);
        $this->assertSame(S::Delivered, $plan->history->to);
        $this->assertSame([[1, 500, '1.0000'], [2, 501, '2.0000']], array_map(fn ($i) => [$i->ofId, $i->productId, $i->quantity->value()], $plan->issues));
        $this->assertSame('0.0000', $plan->finishedGoodsLevels[500]->physical->value());
        $this->assertSame('0.0000', $plan->finishedGoodsLevels[501]->physical->value());
    }

    public function test_the_order_is_delivered_whole_or_not_at_all(): void
    {
        $levels = [500 => $this->fg('2')];
        $planner = new DeliveryPlanner();

        $this->assertDomainError(DeliveryNotReady::CODE, fn () => $planner->plan(S::ReadyForDelivery, [$this->item(1), $this->item(2, O::InProgress)], $levels, $this->deliverCtx()));
        $this->assertDomainError(DeliveryNotReady::CODE, fn () => $planner->plan(S::ReadyForDelivery, [$this->item(1), $this->item(2, O::Completed)], $levels, $this->deliverCtx()));
    }

    public function test_an_open_non_conformity_or_a_missing_packaging_check_blocks_delivery(): void
    {
        $levels = [500 => $this->fg('2')];
        $planner = new DeliveryPlanner();

        $this->assertDomainError(DeliveryNotReady::CODE, fn () => $planner->plan(S::ReadyForDelivery, [$this->item(1, O::Closed, 500, '1', true, true)], $levels, $this->deliverCtx()));
        $this->assertDomainError(DeliveryNotReady::CODE, fn () => $planner->plan(S::ReadyForDelivery, [$this->item(1, O::Closed, 500, '1', false)], $levels, $this->deliverCtx()));
    }

    public function test_a_cancelled_of_is_ignored_and_issues_nothing(): void
    {
        $plan = (new DeliveryPlanner())->plan(
            S::ReadyForDelivery,
            [$this->item(1), $this->item(2, O::Cancelled, 501)],
            [500 => $this->fg('1')],
            $this->deliverCtx(),
        );

        $this->assertCount(1, $plan->issues);
        $this->assertSame(1, $plan->issues[0]->ofId);
    }

    public function test_delivering_again_is_a_no_op(): void
    {
        $levels = [500 => $this->fg('0')];

        $plan = (new DeliveryPlanner())->plan(
            S::Delivered,
            [$this->item(1, O::Closed, 500, '1', true, false, true), $this->item(2, O::Closed, 500, '1', true, false, true)],
            $levels,
            $this->deliverCtx(),
        );

        $this->assertTrue($plan->alreadyDelivered);
        $this->assertNull($plan->history);
        $this->assertSame([], $plan->issues);
        $this->assertSame('0.0000', $plan->finishedGoodsLevels[500]->physical->value());
    }

    public function test_a_half_issued_order_is_an_error(): void
    {
        $this->assertDomainError(PartialDeliveryNotAllowed::CODE, fn () => (new DeliveryPlanner())->plan(
            S::ReadyForDelivery,
            [$this->item(1, O::Closed, 500, '1', true, false, true), $this->item(2)],
            [500 => $this->fg('2')],
            $this->deliverCtx(),
        ));
    }

    public function test_delivery_needs_its_permission_even_for_a_repeated_request(): void
    {
        $planner = new DeliveryPlanner();
        $items = [$this->item(1)];

        $this->assertDomainError(PermissionDenied::CODE, fn () => $planner->plan(S::ReadyForDelivery, $items, [500 => $this->fg('1')], $this->ctx([Permission::OF_CLOSE])));
        $this->assertDomainError(PermissionDenied::CODE, fn () => $planner->plan(S::Delivered, [$this->item(1, O::Closed, 500, '1', true, false, true)], [], $this->ctx([])));
    }

    public function test_only_a_ready_order_can_be_delivered(): void
    {
        $this->assertDomainError(InvalidTransition::CODE, fn () => (new DeliveryPlanner())->plan(S::InProduction, [$this->item(1)], [500 => $this->fg('1')], $this->deliverCtx()));
        $this->assertDomainError(DeliveryNotReady::CODE, fn () => (new DeliveryPlanner())->plan(S::Cancelled, [$this->item(1)], [500 => $this->fg('1')], $this->deliverCtx()));
    }

    public function test_an_order_without_live_ofs_cannot_be_delivered(): void
    {
        $this->assertDomainError(DeliveryNotReady::CODE, fn () => (new DeliveryPlanner())->plan(S::ReadyForDelivery, [], [], $this->deliverCtx()));
        $this->assertDomainError(DeliveryNotReady::CODE, fn () => (new DeliveryPlanner())->plan(S::ReadyForDelivery, [$this->item(1, O::Cancelled)], [], $this->deliverCtx()));
    }

    public function test_two_ofs_of_the_same_product_are_issued_in_sequence(): void
    {
        $plan = (new DeliveryPlanner())->plan(S::ReadyForDelivery, [$this->item(1, O::Closed, 500, '2'), $this->item(2, O::Closed, 500, '3')], [500 => $this->fg('6')], $this->deliverCtx());

        $this->assertSame('1.0000', $plan->finishedGoodsLevels[500]->physical->value());
        $this->assertCount(2, $plan->issues);
    }

    public function test_missing_finished_goods_stock_refuses_the_whole_delivery(): void
    {
        $this->assertDomainError(InsufficientStock::CODE, fn () => (new DeliveryPlanner())->plan(S::ReadyForDelivery, [$this->item(1, O::Closed, 500, '2')], [500 => $this->fg('1')], $this->deliverCtx()));
    }

    public function test_the_inputs_are_not_modified(): void
    {
        $levels = [500 => $this->fg('1')];

        (new DeliveryPlanner())->plan(S::ReadyForDelivery, [$this->item(1)], $levels, $this->deliverCtx());

        $this->assertSame('1.0000', $levels[500]->physical->value());
    }

    public function test_finished_goods_enter_once_at_closure_and_leave_once_at_delivery(): void
    {
        $fg = $this->fg('0');
        $closureInput = new OfClosureInput(10, 500, $this->pcs('2'), O::Completed, true, false);

        $closed = (new OfClosure())->plan($closureInput, [], [], $fg, $this->ctx([Permission::OF_CLOSE]));
        $this->assertSame('2.0000', $closed->finishedGoodsLevel->physical->value());

        $delivery = (new DeliveryPlanner())->plan(
            S::ReadyForDelivery,
            [$this->item(10, O::Closed, 500, '2')],
            [500 => $closed->finishedGoodsLevel],
            $this->deliverCtx(),
        );

        $this->assertSame('0.0000', $delivery->finishedGoodsLevels[500]->physical->value());
        $this->assertCount(1, $delivery->issues);
    }
}
