<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Enums\ReservationStatus as S;
use App\Domain\Inventory\Workflows\ReservationWorkflow;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ReservationWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new ReservationWorkflow(), S::class, [
            [S::Active, S::PartiallyConsumed],
            [S::Active, S::Consumed],
            [S::PartiallyConsumed, S::Consumed],
            [S::Active, S::Released],
            [S::PartiallyConsumed, S::Released],
        ]);
    }

    public function test_first_consumption_moves_to_partially_consumed(): void
    {
        $this->assertEachFactIsRequired(new ReservationWorkflow(), S::Active, S::PartiallyConsumed, [], [ReservationWorkflow::FACT_HAS_CONSUMPTION]);
    }

    public function test_full_consumption_moves_to_consumed(): void
    {
        $w = new ReservationWorkflow();

        $this->assertEachFactIsRequired($w, S::Active, S::Consumed, [], [ReservationWorkflow::FACT_FULLY_CONSUMED]);
        $this->assertEachFactIsRequired($w, S::PartiallyConsumed, S::Consumed, [], [ReservationWorkflow::FACT_FULLY_CONSUMED]);
    }

    public function test_release_at_closure_or_cancellation(): void
    {
        $w = new ReservationWorkflow();

        $this->assertSame(S::Released, $w->apply(S::PartiallyConsumed, S::Released, $this->ctx())->to);
        $this->assertSame(S::Released, $w->apply(S::Active, S::Released, $this->ctx())->to);
    }

    public function test_a_finished_reservation_cannot_change(): void
    {
        $w = new ReservationWorkflow();

        foreach ([S::Consumed, S::Released] as $s) {
            $this->assertTrue($s->isTerminal());
            $this->assertSame([], $w->allowedTargets($s));
        }

        $this->assertFalse(S::Active->isTerminal());
    }
}
