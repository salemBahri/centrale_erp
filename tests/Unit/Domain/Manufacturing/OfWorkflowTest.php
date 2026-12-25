<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Manufacturing\Enums\OfStatus as S;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\Exceptions\InvalidTransition;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OfWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new OfWorkflow(), S::class, [
            [S::Draft, S::Confirmed],
            [S::Confirmed, S::Planned],
            [S::Planned, S::InProgress],
            [S::InProgress, S::Blocked],
            [S::Completed, S::Blocked],
            [S::Blocked, S::InProgress],
            [S::Blocked, S::Completed],
            [S::InProgress, S::Completed],
            [S::Completed, S::Closed],
            [S::Confirmed, S::Cancelled],
            [S::Planned, S::Cancelled],
            [S::InProgress, S::Cancelled],
            [S::Blocked, S::Cancelled],
            [S::Completed, S::Cancelled],
        ]);
    }

    public function test_planning_requires_every_condition(): void
    {
        $this->assertEachFactIsRequired(
            new OfWorkflow(),
            S::Confirmed,
            S::Planned,
            [Permission::OF_PLAN],
            [
                OfWorkflow::FACT_BOM_VERSION_APPROVED,
                OfWorkflow::FACT_ALL_COMPONENTS_AVAILABLE,
                OfWorkflow::FACT_FABRIC_CONFIRMED,
                OfWorkflow::FACT_ADVANCE_CHECK_PASSED,
            ],
        );
    }

    public function test_only_the_planning_permission_can_plan(): void
    {
        $w = new OfWorkflow();
        $facts = [
            'bom_version_approved' => true,
            'all_components_available' => true,
            'fabric_confirmed' => true,
            'advance_check_passed' => true,
        ];

        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Confirmed, S::Planned, $this->ctx([], null, $facts)));
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Confirmed, S::Planned, $this->ctx([Permission::OF_CLOSE], null, $facts)));
    }

    public function test_an_of_cannot_skip_planning(): void
    {
        $this->assertDomainError(InvalidTransition::CODE, fn () => (new OfWorkflow())->apply(S::Confirmed, S::InProgress, $this->ctx([Permission::OF_PLAN])));
    }

    public function test_work_starts_and_completes_by_system_events(): void
    {
        $w = new OfWorkflow();

        $this->assertSame(S::InProgress, $w->apply(S::Planned, S::InProgress, $this->ctx())->to);
        $this->assertEachFactIsRequired($w, S::InProgress, S::Completed, [], [OfWorkflow::FACT_ALL_WORK_ORDERS_DONE]);
    }

    public function test_closing_needs_permission_no_open_nc_and_passed_packaging(): void
    {
        $w = new OfWorkflow();

        $this->assertEachFactIsRequired($w, S::Completed, S::Closed, [Permission::OF_CLOSE], [
            OfWorkflow::FACT_NO_OPEN_NONCONFORMITY,
            OfWorkflow::FACT_PACKAGING_CHECK_PASSED,
        ]);
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Completed, S::Closed, $this->ctx([], null, [
            'no_open_nonconformity' => true,
            'packaging_check_passed' => true,
        ])));
    }

    public function test_closing_twice_is_not_a_transition(): void
    {
        $w = new OfWorkflow();

        $this->assertFalse($w->canTransition(S::Closed, S::Closed));
        $this->assertDomainError(InvalidTransition::CODE, fn () => $w->apply(S::Closed, S::Closed, $this->ctx([Permission::OF_CLOSE])));
    }

    public function test_blocking_needs_a_reason_from_progress_or_completed(): void
    {
        $w = new OfWorkflow();

        foreach ([S::InProgress, S::Completed] as $from) {
            $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply($from, S::Blocked, $this->ctx([Permission::NC_OPEN])));
            $this->assertSame(S::Blocked, $w->apply($from, S::Blocked, $this->ctx([Permission::NC_OPEN], 'defect on frame'))->to);
            $this->assertSame(S::Blocked, $w->apply($from, S::Blocked, $this->ctx([Permission::WORKORDER_OPERATE], 'machine'))->to);
        }

        $this->assertFalse($w->canTransition(S::Planned, S::Blocked));
    }

    public function test_unblocking_needs_every_block_period_closed(): void
    {
        $w = new OfWorkflow();

        foreach ([S::InProgress, S::Completed] as $previous) {
            $this->assertEachFactIsRequired($w, S::Blocked, $previous, [], [OfWorkflow::FACT_NO_OPEN_BLOCK_PERIODS]);
        }
    }

    public function test_cancel_before_start_accepts_either_cancel_permission_without_reason(): void
    {
        $w = new OfWorkflow();

        foreach ([S::Confirmed, S::Planned] as $from) {
            foreach ([Permission::ORDER_CANCEL, Permission::OF_CANCEL] as $permission) {
                $entry = $w->apply($from, S::Cancelled, $this->ctx([$permission]));
                $this->assertSame(S::Cancelled, $entry->to);
                $this->assertNull($entry->reason);
            }

            $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply($from, S::Cancelled, $this->ctx([Permission::OF_PLAN])));
        }
    }

    public function test_cancel_after_start_needs_dedicated_permission_and_reason(): void
    {
        $w = new OfWorkflow();

        foreach ([S::InProgress, S::Blocked, S::Completed] as $from) {
            $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL, Permission::OF_CANCEL], 'why')));
            $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL_AFTER_START])));

            $entry = $w->apply($from, S::Cancelled, $this->ctx([Permission::ORDER_CANCEL_AFTER_START], 'client cancelled'));
            $this->assertSame('client cancelled', $entry->reason);
        }
    }

    public function test_closed_and_cancelled_are_final(): void
    {
        $w = new OfWorkflow();

        foreach ([S::Closed, S::Cancelled] as $s) {
            $this->assertTrue($s->isTerminal());
            $this->assertFalse($s->isActive());
            $this->assertSame([], $w->allowedTargets($s));
        }
    }

    public function test_activity_and_started_flags(): void
    {
        foreach ([S::Draft, S::Confirmed, S::Planned, S::InProgress, S::Blocked, S::Completed] as $s) {
            $this->assertTrue($s->isActive());
        }

        foreach ([S::Draft, S::Confirmed, S::Planned, S::Cancelled] as $s) {
            $this->assertFalse($s->hasProductionStarted());
        }

        foreach ([S::InProgress, S::Blocked, S::Completed, S::Closed] as $s) {
            $this->assertTrue($s->hasProductionStarted());
        }
    }

    public function test_a_failed_guard_names_the_missing_condition(): void
    {
        try {
            (new OfWorkflow())->apply(S::Confirmed, S::Planned, $this->ctx([Permission::OF_PLAN], null, [
                'bom_version_approved' => true,
                'all_components_available' => false,
                'fabric_confirmed' => true,
                'advance_check_passed' => true,
            ]));
            $this->fail('Expected GuardFailed.');
        } catch (GuardFailed $e) {
            $this->assertSame('all_components_available', $e->context()['fact']);
        }
    }
}
