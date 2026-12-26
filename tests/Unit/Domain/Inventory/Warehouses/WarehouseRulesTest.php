<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Inventory\Exceptions\CustomerFabricNotCompanyStock;
use App\Domain\Inventory\Exceptions\WarehouseNotReservable;
use App\Domain\Inventory\Exceptions\WarehouseOwnershipMismatch;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Inventory\Warehouses\WarehouseRules;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class WarehouseRulesTest extends TestCase
{
    use WorkflowTestHelpers;

    private WarehouseRules $rules;

    protected function setUp(): void
    {
        $this->rules = new WarehouseRules();
    }

    public function test_company_goods_can_go_into_company_and_quarantine_warehouses(): void
    {
        $this->rules->assertReceiptAllowed(WarehouseKind::Company, FabricOwnership::Company);
        $this->rules->assertReceiptAllowed(WarehouseKind::Quarantine, FabricOwnership::Company);

        $this->addToAssertionCount(2);
    }

    public function test_customer_goods_can_go_into_a_customer_goods_warehouse(): void
    {
        $this->rules->assertReceiptAllowed(WarehouseKind::CustomerGoods, FabricOwnership::Customer);

        $this->addToAssertionCount(1);
    }

    public function test_customer_goods_never_go_into_company_stock_or_quarantine(): void
    {
        foreach ([WarehouseKind::Company, WarehouseKind::Quarantine] as $kind) {
            try {
                $this->rules->assertReceiptAllowed($kind, FabricOwnership::Customer);
                $this->fail("Expected a refusal for {$kind->value}.");
            } catch (CustomerFabricNotCompanyStock) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_company_goods_never_go_into_a_customer_goods_warehouse(): void
    {
        $this->assertDomainError(
            WarehouseOwnershipMismatch::CODE,
            fn () => $this->rules->assertReceiptAllowed(WarehouseKind::CustomerGoods, FabricOwnership::Company),
        );
    }

    public function test_only_a_company_warehouse_can_be_reserved_from(): void
    {
        $this->rules->assertReservable(WarehouseKind::Company);
        $this->addToAssertionCount(1);

        foreach ([WarehouseKind::Quarantine, WarehouseKind::CustomerGoods] as $kind) {
            $this->assertDomainError(WarehouseNotReservable::CODE, fn () => $this->rules->assertReservable($kind));
        }
    }
}
