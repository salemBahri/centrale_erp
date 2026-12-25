<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Sales\Enums\SalesOrderStatus as S;
use App\Domain\Sales\Workflows\SalesOrderWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class SalesOrderWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new SalesOrderWorkflow(), S::class, [
            [S::Confirmed, S::InProduction],
            [S::InProduction, S::ReadyForDelivery],
            [S::ReadyForDelivery, S::Delivered],
            [S::Confirmed, S::Cancelled],
            [S::InProduction, S::Cancelled],
            [S::ReadyForDelivery, S::Cancelled],
        ]);
    }

    public function test_production_starts_when_an_of_has_started(): void
    {
        $this->assertEachFactIsRequired(new SalesOrderWorkflow(), S::Confirmed, S::InProduction, [], [SalesOrderWorkflow::FACT_ANY_OF_STARTED]);
    }

    public function test_ready_state_requires_derived_readiness(): void
    {
        $this->assertEachFactIsRequired(new SalesOrderWorkflow(), S::InProduction, S::ReadyForDelivery, [], [SalesOrderWorkflow::FACT_DELIVERY_READY]);
    }

    public function test_delivery_is_whole_order_only_and_needs_permission(): void
    {
        $w = new SalesOrderWorkflow();

        $this->assertEachFactIsRequired($w, S::ReadyForDelivery, S::Delivered, [Permission::ORDER_DELIVER], [SalesOrderWorkflow::FACT_DELIVERY_READY]);
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::ReadyForDelivery, S::Delivered, $this->ctx([], null, ['delivery_ready' => true])));
    }

    public function test_cannot_skip_ready_state_when_delivering(): void
    {
        $this->assertFalse((new SalesOrderWorkflow())->canTransition(S::InProduction, S::Delivered));
        $this->assertFalse((new SalesOrderWorkflow())->canTransition(S::Confirmed, S::Delivered));
    }

    public function test_cancel_before_production_needs_no_reason(): void
    {
        $entry = (new SalesOrderWorkflow())->apply(S::Confirmed, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL]));

        $this->assertSame(S::Cancelled, $entry->to);
        $this->assertNull($entry->reason);
    }

    public function test_cancel_after_production_start_needs_permission_and_reason(): void
    {
        $w = new SalesOrderWorkflow();

        foreach ([S::InProduction, S::ReadyForDelivery] as $from) {
            $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL], 'reason')));
            $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL_AFTER_START])));

            $entry = $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'customer withdrew'));
            $this->assertSame('customer withdrew', $entry->reason);
        }
    }

    public function test_terminal_states_and_production_flag(): void
    {
        $w = new SalesOrderWorkflow();

        foreach ([S::Delivered, S::Cancelled] as $s) {
            $this->assertTrue($s->isTerminal());
            $this->assertSame([], $w->allowedTargets($s));
        }

        $this->assertFalse(S::Confirmed->hasProductionStarted());
        $this->assertTrue(S::InProduction->hasProductionStarted());
        $this->assertTrue(S::ReadyForDelivery->hasProductionStarted());
    }
}
