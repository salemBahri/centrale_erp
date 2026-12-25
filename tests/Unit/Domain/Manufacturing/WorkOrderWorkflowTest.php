<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Manufacturing\Enums\WorkOrderStatus as S;
use App\Domain\Manufacturing\Workflows\WorkOrderWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class WorkOrderWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new WorkOrderWorkflow(), S::class, [
            [S::Pending, S::Ready],
            [S::Ready, S::InProgress],
            [S::InProgress, S::Paused],
            [S::Paused, S::InProgress],
            [S::InProgress, S::Done],
            [S::Ready, S::Blocked],
            [S::InProgress, S::Blocked],
            [S::Paused, S::Blocked],
            [S::Blocked, S::Ready],
            [S::Blocked, S::InProgress],
            [S::Blocked, S::Paused],
            [S::Pending, S::Cancelled],
            [S::Ready, S::Cancelled],
            [S::InProgress, S::Cancelled],
            [S::Paused, S::Cancelled],
            [S::Blocked, S::Cancelled],
        ]);
    }

    public function test_becoming_ready_needs_the_previous_operation_checked(): void
    {
        $this->assertEachFactIsRequired(new WorkOrderWorkflow(), S::Pending, S::Ready, [], [WorkOrderWorkflow::FACT_PREVIOUS_CHECK_PASSED]);
    }

    public function test_start_needs_runnable_of_assignment_and_previous_check(): void
    {
        $this->assertEachFactIsRequired(
            new WorkOrderWorkflow(),
            S::Ready,
            S::InProgress,
            [Permission::WORKORDER_OPERATE],
            [
                WorkOrderWorkflow::FACT_OF_RUNNABLE,
                WorkOrderWorkflow::FACT_EMPLOYEE_ASSIGNED,
                WorkOrderWorkflow::FACT_WORK_CENTER_ASSIGNED,
                WorkOrderWorkflow::FACT_PREVIOUS_CHECK_PASSED,
            ],
        );
    }

    public function test_a_blocked_of_stops_its_work_orders_from_starting_or_resuming(): void
    {
        $w = new WorkOrderWorkflow();

        $this->assertEachFactIsRequired($w, S::Paused, S::InProgress, [Permission::WORKORDER_OPERATE], [WorkOrderWorkflow::FACT_OF_RUNNABLE]);
    }

    public function test_pause_and_complete(): void
    {
        $w = new WorkOrderWorkflow();

        $this->assertSame(S::Paused, $w->apply(S::InProgress, S::Paused, $this->ctx([Permission::WORKORDER_OPERATE]))->to);
        $this->assertEachFactIsRequired($w, S::InProgress, S::Done, [Permission::WORKORDER_OPERATE], [WorkOrderWorkflow::FACT_ACTUALS_RECORDED]);
    }

    public function test_every_operator_action_needs_the_operate_permission(): void
    {
        $w = new WorkOrderWorkflow();

        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::InProgress, S::Paused, $this->ctx([Permission::NC_OPEN])));
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::InProgress, S::Blocked, $this->ctx([], 'reason')));
    }

    public function test_block_needs_a_reason_from_any_active_state(): void
    {
        $w = new WorkOrderWorkflow();

        foreach ([S::Ready, S::InProgress, S::Paused] as $from) {
            $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply($from, S::Blocked, $this->ctx([Permission::WORKORDER_OPERATE], '  ')));
            $this->assertSame(S::Blocked, $w->apply($from, S::Blocked, $this->ctx([Permission::WORKORDER_OPERATE], 'missing part'))->to);
        }
    }

    public function test_unblock_needs_its_own_permission(): void
    {
        $w = new WorkOrderWorkflow();
        $facts = ['of_runnable' => true];

        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Blocked, S::InProgress, $this->ctx([Permission::WORKORDER_OPERATE], null, $facts)));
        $this->assertSame(S::InProgress, $w->apply(S::Blocked, S::InProgress, $this->ctx([Permission::WORKORDER_UNBLOCK], null, $facts))->to);
    }

    public function test_cancellation_cascade_is_system_driven_and_done_is_final(): void
    {
        $w = new WorkOrderWorkflow();

        $this->assertSame(S::Cancelled, $w->apply(S::Pending, S::Cancelled, $this->ctx())->to);
        $this->assertFalse($w->canTransition(S::Done, S::Cancelled));
        $this->assertSame([], $w->allowedTargets(S::Done));
        $this->assertTrue(S::Done->isTerminal());
        $this->assertFalse(S::Blocked->isTerminal());
    }
}
