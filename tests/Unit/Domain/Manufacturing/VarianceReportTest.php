<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Manufacturing\Rules\VarianceReport;
use App\Domain\Shared\Exceptions\UnitMismatch;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class VarianceReportTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v, string $unit = 'm'): Quantity
    {
        return Quantity::of($v, new Unit($unit));
    }

    public function test_variance_is_actual_minus_planned_per_product(): void
    {
        $r = VarianceReport::build([1 => $this->q('12'), 2 => $this->q('4')], [1 => $this->q('10'), 2 => $this->q('5')], 0, 0);

        $this->assertSame([1, 2], array_map(fn ($l) => $l->productId, $r->materials));
        $this->assertSame('-2.0000', $r->materials[0]->variance->value());
        $this->assertSame('1.0000', $r->materials[1]->variance->value());
    }

    public function test_unplanned_and_unused_materials_are_included(): void
    {
        $r = VarianceReport::build([1 => $this->q('3')], [2 => $this->q('1.5')], 0, 0);

        $this->assertSame([1, 2], array_map(fn ($l) => $l->productId, $r->materials));
        $this->assertSame('-3.0000', $r->materials[0]->variance->value());
        $this->assertSame('0.0000', $r->materials[1]->planned->value());
        $this->assertSame('1.5000', $r->materials[1]->variance->value());
    }

    public function test_time_variance_is_signed_minutes(): void
    {
        $this->assertSame(15, VarianceReport::build([], [], 120, 135)->timeVarianceMinutes());
        $this->assertSame(-20, VarianceReport::build([], [], 120, 100)->timeVarianceMinutes());
    }

    public function test_threshold_flags_come_from_the_supplied_setting_only(): void
    {
        $config = OverconsumptionConfig::of('10', OverconsumptionPolicy::Warn);
        $planned = [1 => $this->q('100'), 2 => $this->q('100')];
        $actual = [1 => $this->q('110'), 2 => $this->q('110.0001')];

        $with = VarianceReport::build($planned, $actual, 0, 0, $config);
        $without = VarianceReport::build($planned, $actual, 0, 0);

        $this->assertFalse($with->materials[0]->exceedsThreshold);
        $this->assertTrue($with->materials[1]->exceedsThreshold);
        $this->assertTrue($with->hasOverconsumption());
        $this->assertNull($without->materials[0]->exceedsThreshold);
        $this->assertFalse($without->hasOverconsumption());
    }

    public function test_units_must_match_per_product(): void
    {
        $this->assertDomainError(UnitMismatch::CODE, fn () => VarianceReport::build([1 => $this->q('1')], [1 => $this->q('1', 'kg')], 0, 0));
    }

    public function test_negative_minutes_are_a_programming_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        VarianceReport::build([], [], -1, 0);
    }

    public function test_an_empty_report_is_valid(): void
    {
        $r = VarianceReport::build([], [], 0, 0);

        $this->assertSame([], $r->materials);
        $this->assertFalse($r->hasOverconsumption());
    }
}
