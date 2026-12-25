<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Decimal\RoundingStrategy;
use App\Domain\Shared\Exceptions\IncompatibleUnits;
use App\Domain\Shared\Exceptions\RoundingRequired;
use App\Domain\Shared\Exceptions\UnknownUnit;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\StandardUnits;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCatalog;
use App\Domain\Shared\Quantity\UnitConverter;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class UnitConverterTest extends TestCase
{
    use WorkflowTestHelpers;

    private UnitConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new UnitConverter(new UnitCatalog(StandardUnits::all()));
    }

    private function q(string $value, string $unit): Quantity
    {
        return Quantity::of($value, new Unit($unit));
    }

    private function convert(string $value, string $from, string $to): string
    {
        return $this->converter->convert($this->q($value, $from), new Unit($to))->value();
    }

    public function test_lengths_convert_both_ways(): void
    {
        $this->assertSame('1.5000', $this->convert('150', 'cm', 'm'));
        $this->assertSame('150.0000', $this->convert('1.5', 'm', 'cm'));
        $this->assertSame('2.5000', $this->convert('2500', 'mm', 'm'));
        $this->assertSame('25.0000', $this->convert('2.5', 'cm', 'mm'));
    }

    public function test_the_metre_and_the_linear_metre_convert_one_to_one(): void
    {
        $this->assertSame('12.5000', $this->convert('12.5', 'm', 'ml'));
        $this->assertSame('12.5000', $this->convert('12.5', 'ml', 'm'));
        $this->assertSame('1250.0000', $this->convert('12.5', 'ml', 'cm'));
    }

    public function test_masses_convert(): void
    {
        $this->assertSame('2.5000', $this->convert('2500', 'g', 'kg'));
        $this->assertSame('750.0000', $this->convert('0.75', 'kg', 'g'));
    }

    public function test_volumes_convert(): void
    {
        $this->assertSame('1.5000', $this->convert('1500', 'l', 'm3'));
        $this->assertSame('1500.0000', $this->convert('1.5', 'm3', 'l'));
    }

    public function test_the_result_carries_the_target_unit(): void
    {
        $result = $this->converter->convert($this->q('150', 'cm'), new Unit('m'));

        $this->assertSame('m', $result->unit()->code);
    }

    public function test_converting_to_the_same_unit_changes_nothing(): void
    {
        $quantity = $this->q('42.5', 'm');

        $this->assertTrue($this->converter->convert($quantity, new Unit('m'))->equals($quantity));
    }

    public function test_the_sign_is_kept(): void
    {
        $this->assertSame('-150.0000', $this->convert('-1.5', 'm', 'cm'));
        $this->assertSame('0.0000', $this->convert('0', 'm', 'cm'));
    }

    public function test_units_of_different_categories_do_not_convert(): void
    {
        foreach ([['kg', 'm'], ['m', 'm2'], ['m', 'm3'], ['pce', 'kg'], ['l', 'kg']] as [$from, $to]) {
            $this->assertDomainError(IncompatibleUnits::CODE, fn () => $this->convert('1', $from, $to));
        }
    }

    public function test_an_unknown_unit_is_refused_on_either_side(): void
    {
        $this->assertDomainError(UnknownUnit::CODE, fn () => $this->convert('1', 'roll', 'm'));
        $this->assertDomainError(UnknownUnit::CODE, fn () => $this->convert('1', 'm', 'roll'));
    }

    public function test_a_result_with_more_decimals_than_a_quantity_is_refused_without_a_rounding_rule(): void
    {
        $this->expectException(RoundingRequired::class);

        $this->convert('0.0001', 'mm', 'm');
    }

    public function test_the_given_rounding_rule_decides_the_result(): void
    {
        $alwaysUp = new class implements RoundingStrategy {
            public function round(string $value, int $scale): string
            {
                return '0.0001';
            }
        };

        $result = $this->converter->convert($this->q('0.0001', 'mm'), new Unit('m'), $alwaysUp);

        $this->assertSame('0.0001', $result->value());
    }

    public function test_a_conversion_that_is_exact_needs_no_rounding_rule(): void
    {
        $this->assertSame('0.0005', $this->convert('0.5', 'mm', 'm'));
    }
}
