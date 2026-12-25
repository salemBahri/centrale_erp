<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Enums\OverconsumptionOutcome as Outcome;
use App\Domain\Inventory\Enums\OverconsumptionPolicy as Policy;
use App\Domain\Inventory\Rules\ConsumptionOverride;
use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Inventory\Rules\OverconsumptionEvaluator;
use App\Domain\Shared\Exceptions\InvalidSettingValue;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\Exceptions\UnitMismatch;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\InMemorySettings;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OverconsumptionTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v, string $unit = 'm'): Quantity
    {
        return Quantity::of($v, new Unit($unit));
    }

    private function config(string $percent = '10', Policy $policy = Policy::Block): OverconsumptionConfig
    {
        return OverconsumptionConfig::of($percent, $policy);
    }

    private function override(string $reason = 'urgent order', array $permissions = [Permission::OVERRIDES_CONSUMPTION]): ConsumptionOverride
    {
        return new ConsumptionOverride('u7', $reason, $permissions);
    }

    public function test_config_is_read_from_settings(): void
    {
        $config = OverconsumptionConfig::fromSettings(new InMemorySettings([
            'overconsumption_percent' => '10',
            'overconsumption_policy' => 'override_with_permission',
        ]));

        $this->assertSame('10', $config->percent);
        $this->assertSame(Policy::OverrideWithPermission, $config->policy);
    }

    public function test_missing_or_invalid_settings_are_refused_not_defaulted(): void
    {
        $this->assertDomainError(SettingMissing::CODE, fn () => OverconsumptionConfig::fromSettings(new InMemorySettings([])));
        $this->assertDomainError(SettingMissing::CODE, fn () => OverconsumptionConfig::fromSettings(new InMemorySettings(['overconsumption_percent' => '10'])));
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => OverconsumptionConfig::fromSettings(new InMemorySettings(['overconsumption_percent' => 'abc', 'overconsumption_policy' => 'warn'])));
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => OverconsumptionConfig::fromSettings(new InMemorySettings(['overconsumption_percent' => '-5', 'overconsumption_policy' => 'warn'])));
        $this->assertDomainError(InvalidSettingValue::CODE, fn () => OverconsumptionConfig::fromSettings(new InMemorySettings(['overconsumption_percent' => '10', 'overconsumption_policy' => 'maybe'])));
    }

    public function test_the_threshold_comes_from_the_setting_and_is_not_hard_coded(): void
    {
        $evaluator = new OverconsumptionEvaluator();
        $planned = $this->q('100');
        $actual = $this->q('120');

        $this->assertTrue($evaluator->evaluate($planned, $actual, $this->config('10'))->exceedsThreshold());
        $this->assertFalse($evaluator->evaluate($planned, $actual, $this->config('25.5'))->exceedsThreshold());
        $this->assertFalse($evaluator->evaluate($planned, $actual, $this->config('20'))->exceedsThreshold());
        $this->assertTrue($evaluator->evaluate($planned, $actual, $this->config('19.9999'))->exceedsThreshold());
    }

    public function test_exactly_at_the_limit_is_within_and_one_step_over_is_exceeded(): void
    {
        $evaluator = new OverconsumptionEvaluator();

        $this->assertSame(Outcome::Within, $evaluator->evaluate($this->q('100'), $this->q('110'), $this->config('10'))->outcome);
        $this->assertSame(Outcome::ExceededBlocked, $evaluator->evaluate($this->q('100'), $this->q('110.0001'), $this->config('10'))->outcome);
        $this->assertSame(Outcome::Within, $evaluator->evaluate($this->q('12'), $this->q('13.2'), $this->config('10'))->outcome);
        $this->assertSame(Outcome::ExceededBlocked, $evaluator->evaluate($this->q('12'), $this->q('13.2001'), $this->config('10'))->outcome);
    }

    public function test_zero_percent_allows_no_excess(): void
    {
        $evaluator = new OverconsumptionEvaluator();

        $this->assertSame(Outcome::Within, $evaluator->evaluate($this->q('100'), $this->q('100'), $this->config('0'))->outcome);
        $this->assertTrue($evaluator->evaluate($this->q('100'), $this->q('100.0001'), $this->config('0'))->exceedsThreshold());
    }

    public function test_consuming_less_than_planned_is_within_with_no_excess(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('80'), $this->config());

        $this->assertSame(Outcome::Within, $d->outcome);
        $this->assertTrue($d->excess->isZero());
        $this->assertTrue($d->allowsConsumption());
    }

    public function test_unplanned_material_counts_as_exceeded(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('0'), $this->q('0.0001'), $this->config());

        $this->assertTrue($d->exceedsThreshold());
    }

    public function test_the_excess_is_reported(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('125'), $this->config('10', Policy::Warn));

        $this->assertSame('25.0000', $d->excess->value());
    }

    public function test_warn_policy_allows_with_a_warning(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('150'), $this->config('10', Policy::Warn));

        $this->assertSame(Outcome::ExceededWarned, $d->outcome);
        $this->assertTrue($d->allowsConsumption());
    }

    public function test_block_policy_refuses_even_with_an_override(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('150'), $this->config('10', Policy::Block), $this->override());

        $this->assertSame(Outcome::ExceededBlocked, $d->outcome);
        $this->assertFalse($d->allowsConsumption());
    }

    public function test_override_policy_refuses_without_an_override(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('150'), $this->config('10', Policy::OverrideWithPermission));

        $this->assertSame(Outcome::ExceededBlocked, $d->outcome);
    }

    public function test_an_authorized_override_with_a_reason_allows_and_is_recorded(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('150'), $this->config('10', Policy::OverrideWithPermission), $this->override(' urgent order '));

        $this->assertSame(Outcome::ExceededOverridden, $d->outcome);
        $this->assertTrue($d->allowsConsumption());
        $this->assertSame('u7', $d->overrideActorId);
        $this->assertSame('urgent order', $d->overrideReason);
    }

    public function test_an_override_needs_the_permission_and_a_reason(): void
    {
        $evaluator = new OverconsumptionEvaluator();
        $config = $this->config('10', Policy::OverrideWithPermission);

        $this->assertDomainError(PermissionDenied::CODE, fn () => $evaluator->evaluate($this->q('100'), $this->q('150'), $config, $this->override('reason', [])));
        $this->assertDomainError(ReasonRequired::CODE, fn () => $evaluator->evaluate($this->q('100'), $this->q('150'), $config, $this->override('  ')));
    }

    public function test_an_override_is_ignored_when_consumption_is_within_the_threshold(): void
    {
        $d = (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('105'), $this->config('10', Policy::OverrideWithPermission), $this->override('', []));

        $this->assertSame(Outcome::Within, $d->outcome);
    }

    public function test_units_must_match(): void
    {
        $this->assertDomainError(UnitMismatch::CODE, fn () => (new OverconsumptionEvaluator())->evaluate($this->q('100'), $this->q('100', 'kg'), $this->config()));
    }

    public function test_policy_values_from_settings(): void
    {
        $this->assertSame(Policy::Block, Policy::fromSetting('BLOCK'));
        $this->assertSame(Policy::Warn, Policy::fromSetting(' warn '));
    }
}
