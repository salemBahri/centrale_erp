<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Domain\Shared\Quantity\UnitDefinition;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class UnitDefinitionTest extends TestCase
{
    use WorkflowTestHelpers;

    private function make(string $factor, bool $base = false): UnitDefinition
    {
        return new UnitDefinition(new Unit('cm'), UnitCategory::Length, $factor, $base);
    }

    public function test_a_unit_keeps_what_it_was_given(): void
    {
        $definition = $this->make('0.01');

        $this->assertSame('cm', $definition->unit->code);
        $this->assertSame(UnitCategory::Length, $definition->category);
        $this->assertSame('0.01', $definition->factorToBase);
        $this->assertFalse($definition->isBase);
    }

    public function test_the_factor_may_have_up_to_eight_decimals(): void
    {
        $this->assertSame('0.00000001', $this->make('0.00000001')->factorToBase);
        $this->assertSame('1000', $this->make('1000')->factorToBase);
    }

    public function test_the_factor_must_be_positive(): void
    {
        foreach (['0', '0.00000000', '-1', '-0.5'] as $bad) {
            $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => $this->make($bad));
        }
    }

    public function test_the_factor_must_be_a_plain_number_with_at_most_eight_decimals(): void
    {
        foreach (['', 'abc', '1,5', '1e3', '.5', '0.000000001'] as $bad) {
            $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => $this->make($bad));
        }
    }

    public function test_a_base_unit_must_have_a_factor_of_one(): void
    {
        $this->assertTrue($this->make('1', true)->isBase);
        $this->assertTrue($this->make('1.00000000', true)->isBase);

        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => $this->make('0.01', true));
    }

    public function test_a_unit_that_is_not_base_may_also_have_a_factor_of_one(): void
    {
        $this->assertFalse((new UnitDefinition(new Unit('ml'), UnitCategory::Length, '1'))->isBase);
    }
}
