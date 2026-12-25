<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Enums\FabricOwnership as Owner;
use App\Domain\Inventory\Exceptions\CustomerFabricNotCompanyStock;
use App\Domain\Inventory\Rules\ComponentRequirement;
use App\Domain\Inventory\Rules\FabricSeparation;
use App\Domain\Inventory\Rules\ReservationPlanner;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class FabricSeparationTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    public function test_company_and_customer_components_are_split(): void
    {
        $split = (new FabricSeparation())->split([
            new ComponentRequirement(1, $this->q('6'), Owner::Company),
            new ComponentRequirement(2, $this->q('8'), Owner::Customer),
            new ComponentRequirement(3, $this->q('1'), Owner::Company),
        ]);

        $this->assertSame([1, 3], array_map(fn ($r) => $r->productId, $split->company));
        $this->assertSame([2], array_map(fn ($c) => $c->productId, $split->customer));
    }

    public function test_customer_fabric_is_never_reserved_from_company_stock(): void
    {
        $split = (new FabricSeparation())->split([
            new ComponentRequirement(1, $this->q('6'), Owner::Company),
            new ComponentRequirement(2, $this->q('8'), Owner::Customer),
        ]);

        $decision = (new ReservationPlanner())->decide($split->company, [1 => new StockLevel($this->q('10'), $this->q('0'))]);

        $this->assertTrue($decision->approved);
        $this->assertSame([1], array_map(fn ($r) => $r->productId, $decision->reservations));
    }

    public function test_customer_fabric_cannot_be_received_into_company_stock(): void
    {
        $rule = new FabricSeparation();

        $rule->assertCompanyStock(Owner::Company);
        $this->addToAssertionCount(1);

        $this->assertDomainError(CustomerFabricNotCompanyStock::CODE, fn () => $rule->assertCompanyStock(Owner::Customer));
    }

    public function test_an_order_with_only_customer_fabric_reserves_nothing(): void
    {
        $split = (new FabricSeparation())->split([new ComponentRequirement(2, $this->q('8'), Owner::Customer)]);

        $this->assertSame([], $split->company);
        $this->assertTrue((new ReservationPlanner())->decide($split->company, [])->approved);
    }
}
