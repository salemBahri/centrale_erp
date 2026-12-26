<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Exceptions\UnitInUse;
use App\Domain\Shared\Quantity\UnitRules;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class UnitRulesTest extends TestCase
{
    use WorkflowTestHelpers;

    private UnitRules $rules;

    protected function setUp(): void
    {
        $this->rules = new UnitRules();
    }

    public function test_the_factor_of_a_base_unit_never_changes(): void
    {
        try {
            $this->rules->assertFactorChangeAllowed('m', true, 0);
            $this->fail('Expected a refusal.');
        } catch (InvalidUnitDefinition $e) {
            $this->assertSame('base_factor', $e->context()['reason']);
        }
    }

    public function test_the_factor_of_a_unit_in_use_cannot_change_and_the_refusal_says_how_many(): void
    {
        try {
            $this->rules->assertFactorChangeAllowed('yd', false, 3);
            $this->fail('Expected a refusal.');
        } catch (UnitInUse $e) {
            $this->assertSame(3, $e->context()['items']);
            $this->assertSame('yd', $e->context()['unit']);
        }
    }

    public function test_the_factor_of_a_unit_nothing_uses_can_be_corrected(): void
    {
        $this->rules->assertFactorChangeAllowed('yd', false, 0);

        $this->addToAssertionCount(1);
    }

    public function test_a_base_unit_cannot_be_switched_off_but_another_unit_can(): void
    {
        $this->rules->assertCanSwitchOff('cm', false);
        $this->addToAssertionCount(1);

        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => $this->rules->assertCanSwitchOff('m', true));
    }

    public function test_the_same_factor_written_differently_is_the_same_factor(): void
    {
        $this->assertTrue($this->rules->sameFactor('0.01', '0.01000000'));
        $this->assertTrue($this->rules->sameFactor('1', '1.00000000'));
        $this->assertFalse($this->rules->sameFactor('0.01', '0.02'));
        $this->assertFalse($this->rules->sameFactor('0.00000001', '0.00000002'));
    }
}
