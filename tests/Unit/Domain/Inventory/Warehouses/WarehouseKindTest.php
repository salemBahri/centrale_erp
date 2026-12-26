<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use PHPUnit\Framework\TestCase;

final class WarehouseKindTest extends TestCase
{
    public function test_the_three_kinds(): void
    {
        $this->assertSame(
            ['company', 'customer_goods', 'quarantine'],
            array_map(fn (WarehouseKind $k) => $k->value, WarehouseKind::cases()),
        );
    }

    public function test_company_and_quarantine_hold_company_goods_and_customer_goods_hold_the_customers(): void
    {
        $this->assertSame(FabricOwnership::Company, WarehouseKind::Company->ownership());
        $this->assertSame(FabricOwnership::Company, WarehouseKind::Quarantine->ownership());
        $this->assertSame(FabricOwnership::Customer, WarehouseKind::CustomerGoods->ownership());
    }

    public function test_only_company_stock_can_be_reserved_from(): void
    {
        $this->assertTrue(WarehouseKind::Company->isReservable());
        $this->assertFalse(WarehouseKind::Quarantine->isReservable());
        $this->assertFalse(WarehouseKind::CustomerGoods->isReservable());
    }
}
