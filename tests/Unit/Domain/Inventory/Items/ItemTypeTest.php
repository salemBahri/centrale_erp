<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory\Items;

use App\Domain\Inventory\Items\ItemCodeFormat;
use App\Domain\Inventory\Items\ItemType;
use PHPUnit\Framework\TestCase;

final class ItemTypeTest extends TestCase
{
    public function test_the_types_the_company_uses(): void
    {
        $this->assertSame(
            ['raw_material', 'fabric', 'foam', 'accessory', 'packaging', 'semi_finished', 'finished_product', 'service'],
            array_map(fn (ItemType $t) => $t->value, ItemType::cases()),
        );
    }

    public function test_each_type_has_its_default_prefix(): void
    {
        $this->assertSame('MAT', ItemType::RawMaterial->defaultPrefix());
        $this->assertSame('FAB', ItemType::Fabric->defaultPrefix());
        $this->assertSame('FOM', ItemType::Foam->defaultPrefix());
        $this->assertSame('ACC', ItemType::Accessory->defaultPrefix());
        $this->assertSame('PKG', ItemType::Packaging->defaultPrefix());
        $this->assertSame('SFG', ItemType::SemiFinished->defaultPrefix());
        $this->assertSame('FIN', ItemType::FinishedProduct->defaultPrefix());
        $this->assertSame('SRV', ItemType::Service->defaultPrefix());
    }

    public function test_default_prefixes_are_distinct_and_valid(): void
    {
        $prefixes = array_map(fn (ItemType $t) => $t->defaultPrefix(), ItemType::cases());

        $this->assertSame($prefixes, array_values(array_unique($prefixes)));

        foreach ($prefixes as $prefix) {
            $this->assertSame(1, preg_match(ItemCodeFormat::PREFIX_PATTERN, $prefix), $prefix);
        }
    }

    public function test_unknown_types_are_not_accepted(): void
    {
        $this->assertNull(ItemType::tryFrom('furniture'));
        $this->assertSame(ItemType::Fabric, ItemType::from('fabric'));
    }
}
