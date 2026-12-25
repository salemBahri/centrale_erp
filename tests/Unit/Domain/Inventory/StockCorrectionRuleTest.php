<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Exceptions\CorrectionBelowReserved;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\Rules\StockCorrectionRule;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class StockCorrectionRuleTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    private function level(): StockLevel
    {
        return new StockLevel($this->q('40'), $this->q('2'));
    }

    public function test_a_stock_manager_corrects_with_a_reason_and_leaves_a_trace(): void
    {
        $c = (new StockCorrectionRule())->apply($this->level(), $this->q('38'), 'u5', [Permission::STOCK_CORRECT], '  stocktake difference ');

        $this->assertSame('40.0000', $c->before->physical->value());
        $this->assertSame('38.0000', $c->after->physical->value());
        $this->assertSame('-2.0000', $c->delta->value());
        $this->assertSame('stocktake difference', $c->reason);
        $this->assertSame('u5', $c->actorId);
        $this->assertSame('2.0000', $c->after->reserved->value());
    }

    public function test_an_upward_correction_has_a_positive_delta(): void
    {
        $c = (new StockCorrectionRule())->apply($this->level(), $this->q('45'), 'u5', [Permission::STOCK_CORRECT], 'found a roll');

        $this->assertSame('5.0000', $c->delta->value());
        $this->assertSame('43.0000', $c->after->available()->value());
    }

    public function test_only_the_correction_permission_works(): void
    {
        $rule = new StockCorrectionRule();

        $this->assertDomainError(PermissionDenied::CODE, fn () => $rule->apply($this->level(), $this->q('38'), 'u1', [], 'reason'));
        $this->assertDomainError(PermissionDenied::CODE, fn () => $rule->apply($this->level(), $this->q('38'), 'u1', [Permission::OF_PLAN, Permission::OF_CLOSE], 'reason'));
    }

    public function test_a_reason_is_mandatory(): void
    {
        $rule = new StockCorrectionRule();

        foreach ([null, '', '   '] as $blank) {
            $this->assertDomainError(ReasonRequired::CODE, fn () => $rule->apply($this->level(), $this->q('38'), 'u5', [Permission::STOCK_CORRECT], $blank));
        }
    }

    public function test_permission_is_checked_before_the_reason(): void
    {
        $this->assertDomainError(PermissionDenied::CODE, fn () => (new StockCorrectionRule())->apply($this->level(), $this->q('38'), 'u1', [], null));
    }

    public function test_cannot_correct_below_the_reserved_quantity_or_below_zero(): void
    {
        $rule = new StockCorrectionRule();

        $this->assertDomainError(CorrectionBelowReserved::CODE, fn () => $rule->apply($this->level(), $this->q('1.9999'), 'u5', [Permission::STOCK_CORRECT], 'reason'));
        $this->assertDomainError(InvalidStockMovement::CODE, fn () => $rule->apply($this->level(), $this->q('-1'), 'u5', [Permission::STOCK_CORRECT], 'reason'));
        $this->assertSame('2.0000', $rule->apply($this->level(), $this->q('2'), 'u5', [Permission::STOCK_CORRECT], 'reason')->after->physical->value());
    }
}
