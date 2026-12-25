<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Inventory\Rules\ReservationPlanner;
use App\Domain\Inventory\Rules\ReservationRequest;
use App\Domain\Inventory\StockLevel;
use App\Domain\Manufacturing\Enums\BomVersionStatus;
use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Manufacturing\Rules\PlanningFacts;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Sales\Enums\AdvancePlanningOutcome;
use App\Domain\Sales\Rules\AdvancePlanningDecision;
use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class PlanningFactsTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    private function advance(AdvancePlanningOutcome $outcome): AdvancePlanningDecision
    {
        return new AdvancePlanningDecision($outcome, Money::zero(Currency::TND));
    }

    private function plan(array $facts): O
    {
        return (new OfWorkflow())->apply(O::Confirmed, O::Planned, $this->ctx([Permission::OF_PLAN], null, $facts))->to;
    }

    public function test_an_of_with_everything_in_place_can_be_planned(): void
    {
        $levels = [1 => new StockLevel($this->q('20'), $this->q('0'))];
        $reservation = (new ReservationPlanner())->decide([new ReservationRequest(1, $this->q('12'))], $levels);

        $facts = PlanningFacts::build(BomVersionStatus::Approved, $reservation, true, $this->advance(AdvancePlanningOutcome::Allowed));

        $this->assertSame(O::Planned, $this->plan($facts));
    }

    public function test_each_missing_condition_blocks_planning(): void
    {
        $ok = (new ReservationPlanner())->decide([], []);
        $short = (new ReservationPlanner())->decide([new ReservationRequest(1, $this->q('5'))], []);
        $allowed = $this->advance(AdvancePlanningOutcome::Allowed);

        $cases = [
            'bom_version_approved' => PlanningFacts::build(BomVersionStatus::Draft, $ok, true, $allowed),
            'all_components_available' => PlanningFacts::build(BomVersionStatus::Approved, $short, true, $allowed),
            'fabric_confirmed' => PlanningFacts::build(BomVersionStatus::Approved, $ok, false, $allowed),
            'advance_check_passed' => PlanningFacts::build(BomVersionStatus::Approved, $ok, true, $this->advance(AdvancePlanningOutcome::Blocked)),
        ];

        foreach ($cases as $fact => $facts) {
            $this->assertFalse($facts[$fact]);
            $this->assertDomainError(GuardFailed::CODE, fn () => $this->plan($facts));
        }
    }

    public function test_warning_and_override_outcomes_do_not_block_planning(): void
    {
        $ok = (new ReservationPlanner())->decide([], []);

        foreach ([AdvancePlanningOutcome::AllowedWithWarning, AdvancePlanningOutcome::AllowedByOverride] as $outcome) {
            $facts = PlanningFacts::build(BomVersionStatus::Approved, $ok, true, $this->advance($outcome));

            $this->assertSame(O::Planned, $this->plan($facts));
        }
    }

    public function test_two_ofs_competing_for_the_same_fabric_only_one_can_be_planned(): void
    {
        $planner = new ReservationPlanner();
        $levels = [1 => new StockLevel($this->q('12'), $this->q('0'))];
        $allowed = $this->advance(AdvancePlanningOutcome::Allowed);

        $first = $planner->decide([new ReservationRequest(1, $this->q('8'))], $levels);
        $this->assertSame(O::Planned, $this->plan(PlanningFacts::build(BomVersionStatus::Approved, $first, true, $allowed)));
        $levels = $first->applyTo($levels);

        $second = $planner->decide([new ReservationRequest(1, $this->q('8'))], $levels);
        $this->assertDomainError(GuardFailed::CODE, fn () => $this->plan(PlanningFacts::build(BomVersionStatus::Approved, $second, true, $allowed)));
        $this->assertSame('8.0000', $levels[1]->reserved->value());
    }
}
