<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Sales\Enums\SalesOrderStatus as S;
use App\Domain\Sales\Rules\OfCancellationInput as In;
use App\Domain\Sales\Rules\OrderCancellationPolicy;
use App\Domain\Shared\Exceptions\InvalidTransition;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OrderCancellationPolicyTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_cancelling_before_production_cancels_every_of_without_a_reason(): void
    {
        $plan = (new OrderCancellationPolicy())->plan(S::Confirmed, [new In(10, O::Confirmed), new In(11, O::Planned)], $this->ctx([Permission::ORDER_CANCEL]));

        $this->assertFalse($plan->afterProductionStart);
        $this->assertSame(S::Cancelled, $plan->order->to);
        $this->assertNull($plan->order->reason);
        $this->assertSame([10, 11], array_map(fn ($c) => $c->ofId, $plan->ofCancellations));
        $this->assertSame([], $plan->untouchedOfIds);
    }

    public function test_every_cancelled_of_releases_its_reservation_and_never_returns_consumed_material(): void
    {
        $plan = (new OrderCancellationPolicy())->plan(S::InProduction, [new In(1, O::InProgress), new In(2, O::Planned)], $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'client withdrew'));

        foreach ($plan->ofCancellations as $c) {
            $this->assertTrue($c->releasesUnconsumedReservation);
            $this->assertFalse($c->returnsConsumedMaterials);
        }

        $this->assertCount(2, $plan->ofCancellations);
    }

    public function test_cancelling_after_start_needs_the_dedicated_permission(): void
    {
        $policy = new OrderCancellationPolicy();

        $this->assertDomainError(PermissionDenied::CODE, fn () => $policy->plan(S::InProduction, [new In(1, O::InProgress)], $this->ctx([Permission::ORDER_CANCEL], 'reason')));
    }

    public function test_cancelling_after_start_needs_a_reason(): void
    {
        $policy = new OrderCancellationPolicy();

        $this->assertDomainError(ReasonRequired::CODE, fn () => $policy->plan(S::InProduction, [new In(1, O::InProgress)], $this->ctx([Permission::ORDER_CANCEL_AFTER_START])));
        $this->assertDomainError(ReasonRequired::CODE, fn () => $policy->plan(S::InProduction, [new In(1, O::InProgress)], $this->ctx([Permission::ORDER_CANCEL_AFTER_START], '  ')));
    }

    public function test_after_start_history_keeps_the_reason_and_finished_ofs_are_untouched(): void
    {
        $plan = (new OrderCancellationPolicy())->plan(
            S::InProduction,
            [new In(1, O::Closed), new In(2, O::Blocked), new In(3, O::Completed), new In(4, O::Planned), new In(5, O::Cancelled)],
            $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'customer request'),
        );

        $this->assertTrue($plan->afterProductionStart);
        $this->assertSame('customer request', $plan->order->reason);
        $this->assertSame([2, 3, 4], array_map(fn ($c) => $c->ofId, $plan->ofCancellations));
        $this->assertSame([1, 5], $plan->untouchedOfIds);
        $this->assertSame('customer request', $plan->ofCancellations[0]->history->reason);
        $this->assertSame(O::Blocked, $plan->ofCancellations[0]->from);
    }

    public function test_a_ready_order_is_cancelled_with_the_after_start_rules(): void
    {
        $policy = new OrderCancellationPolicy();

        $this->assertDomainError(ReasonRequired::CODE, fn () => $policy->plan(S::ReadyForDelivery, [new In(1, O::Closed)], $this->ctx([Permission::ORDER_CANCEL_AFTER_START])));

        $plan = $policy->plan(S::ReadyForDelivery, [new In(1, O::Closed)], $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'refused delivery'));
        $this->assertSame([1], $plan->untouchedOfIds);
    }

    public function test_a_lagging_order_status_does_not_hide_started_production(): void
    {
        $policy = new OrderCancellationPolicy();
        $ofs = [new In(1, O::InProgress)];

        $this->assertDomainError(PermissionDenied::CODE, fn () => $policy->plan(S::Confirmed, $ofs, $this->ctx([Permission::ORDER_CANCEL], 'reason')));
        $this->assertDomainError(ReasonRequired::CODE, fn () => $policy->plan(S::Confirmed, $ofs, $this->ctx([Permission::ORDER_CANCEL_AFTER_START])));

        $plan = $policy->plan(S::Confirmed, $ofs, $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'reason'));
        $this->assertTrue($plan->afterProductionStart);
    }

    public function test_a_cancelled_or_delivered_order_cannot_be_cancelled_again(): void
    {
        $policy = new OrderCancellationPolicy();

        foreach ([S::Cancelled, S::Delivered] as $status) {
            $this->assertDomainError(InvalidTransition::CODE, fn () => $policy->plan($status, [], $this->ctx([Permission::ORDER_CANCEL, Permission::ORDER_CANCEL_AFTER_START], 'reason')));
        }
    }

    public function test_an_order_without_ofs_can_be_cancelled(): void
    {
        $plan = (new OrderCancellationPolicy())->plan(S::Confirmed, [], $this->ctx([Permission::ORDER_CANCEL]));

        $this->assertSame([], $plan->ofCancellations);
        $this->assertSame(S::Cancelled, $plan->order->to);
    }
}
