<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Sales\Enums\AdvancePlanningOutcome as Outcome;
use App\Domain\Sales\Enums\AdvancePlanningPolicy as Policy;
use App\Domain\Sales\Rules\AdvancePlanningCheck;
use App\Domain\Sales\Rules\AdvanceStatus;
use App\Domain\Sales\Rules\PlanningOverride;
use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class AdvancePlanningCheckTest extends TestCase
{
    use WorkflowTestHelpers;

    private function advance(string $requested, string $received): AdvanceStatus
    {
        return new AdvanceStatus(Money::of($requested, Currency::TND), Money::of($received, Currency::TND));
    }

    private function override(string $reason = 'trusted partner', array $permissions = [Permission::ADVANCE_PLANNING_OVERRIDE]): PlanningOverride
    {
        return new PlanningOverride('u9', $reason, $permissions);
    }

    public function test_off_never_checks(): void
    {
        $d = AdvancePlanningCheck::evaluate(Policy::Off, $this->advance('300', '0'));

        $this->assertSame(Outcome::Allowed, $d->outcome);
        $this->assertTrue($d->allowsPlanning());
        $this->assertFalse($d->hasWarning());
    }

    public function test_warn_allows_planning_with_a_warning(): void
    {
        $d = AdvancePlanningCheck::evaluate(Policy::Warn, $this->advance('300', '100'));

        $this->assertSame(Outcome::AllowedWithWarning, $d->outcome);
        $this->assertTrue($d->allowsPlanning());
        $this->assertTrue($d->hasWarning());
        $this->assertSame('200.000', $d->outstanding->amount());
    }

    public function test_block_refuses_when_the_advance_is_missing_or_partial(): void
    {
        foreach (['0', '299.999'] as $received) {
            $d = AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', $received));

            $this->assertSame(Outcome::Blocked, $d->outcome);
            $this->assertFalse($d->allowsPlanning());
        }
    }

    public function test_block_allows_when_the_full_advance_was_received(): void
    {
        $d = AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '300'));

        $this->assertSame(Outcome::Allowed, $d->outcome);
        $this->assertFalse($d->hasWarning());
    }

    public function test_block_does_not_apply_when_no_advance_is_required(): void
    {
        $d = AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('0', '0'));

        $this->assertSame(Outcome::Allowed, $d->outcome);
    }

    public function test_authorized_override_with_a_reason_unblocks_and_is_recorded(): void
    {
        $d = AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '0'), $this->override('  trusted partner '));

        $this->assertSame(Outcome::AllowedByOverride, $d->outcome);
        $this->assertTrue($d->allowsPlanning());
        $this->assertSame('u9', $d->overrideActorId);
        $this->assertSame('trusted partner', $d->overrideReason);
    }

    public function test_override_without_permission_is_refused(): void
    {
        $this->assertDomainError(
            PermissionDenied::CODE,
            fn () => AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '0'), $this->override('reason', [Permission::OF_PLAN])),
        );
    }

    public function test_override_without_a_reason_is_refused(): void
    {
        foreach (['', '   '] as $blank) {
            $this->assertDomainError(
                ReasonRequired::CODE,
                fn () => AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '0'), $this->override($blank)),
            );
        }
    }

    public function test_an_override_is_ignored_when_it_is_not_needed(): void
    {
        $bad = $this->override('', []);

        $this->assertSame(Outcome::Allowed, AdvancePlanningCheck::evaluate(Policy::Off, $this->advance('300', '0'), $bad)->outcome);
        $this->assertSame(Outcome::AllowedWithWarning, AdvancePlanningCheck::evaluate(Policy::Warn, $this->advance('300', '0'), $bad)->outcome);
        $this->assertSame(Outcome::Allowed, AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '300'), $bad)->outcome);
    }

    public function test_policy_is_read_from_the_setting_value(): void
    {
        $this->assertSame(Policy::Warn, Policy::fromSetting('Warn'));
        $this->assertSame(Policy::Block, Policy::fromSetting(' BLOCK '));
        $this->assertSame(Policy::Off, Policy::fromSetting('off'));

        $this->assertDomainError(InvalidSettingValue::CODE, fn () => Policy::fromSetting('maybe'));
    }

    public function test_the_decision_feeds_the_of_planning_guard(): void
    {
        $workflow = new OfWorkflow();
        $facts = [
            OfWorkflow::FACT_BOM_VERSION_APPROVED => true,
            OfWorkflow::FACT_ALL_COMPONENTS_AVAILABLE => true,
            OfWorkflow::FACT_FABRIC_CONFIRMED => true,
        ];

        $blocked = AdvancePlanningCheck::evaluate(Policy::Block, $this->advance('300', '0'));
        $this->assertDomainError(GuardFailed::CODE, fn () => $workflow->apply(
            OfStatus::Confirmed,
            OfStatus::Planned,
            $this->ctx([Permission::OF_PLAN], null, $facts + [OfWorkflow::FACT_ADVANCE_CHECK_PASSED => $blocked->allowsPlanning()]),
        ));

        $warned = AdvancePlanningCheck::evaluate(Policy::Warn, $this->advance('300', '0'));
        $entry = $workflow->apply(
            OfStatus::Confirmed,
            OfStatus::Planned,
            $this->ctx([Permission::OF_PLAN], null, $facts + [OfWorkflow::FACT_ADVANCE_CHECK_PASSED => $warned->allowsPlanning()]),
        );
        $this->assertSame(OfStatus::Planned, $entry->to);
    }
}
