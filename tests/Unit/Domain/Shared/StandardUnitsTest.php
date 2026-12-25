<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\StandardUnits;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCatalog;
use App\Domain\Shared\Quantity\UnitConverter;
use PHPUnit\Framework\TestCase;

final class StandardUnitsTest extends TestCase
{
    public function test_they_form_a_valid_catalog(): void
    {
        $catalog = new UnitCatalog(StandardUnits::all());

        $this->assertCount(10, $catalog->all());
    }

    public function test_they_are_the_units_the_company_uses(): void
    {
        $codes = array_map(fn ($d) => $d->unit->code, StandardUnits::all());
        sort($codes);

        $this->assertSame(['cm', 'g', 'kg', 'l', 'm', 'm2', 'm3', 'ml', 'mm', 'pce'], $codes);
    }

    public function test_each_category_has_exactly_one_base_unit(): void
    {
        $bases = array_map(
            fn ($d) => $d->unit->code,
            array_values(array_filter(StandardUnits::all(), fn ($d) => $d->isBase)),
        );
        sort($bases);

        $this->assertSame(['kg', 'm', 'm2', 'm3', 'pce'], $bases);
    }

    public function test_the_metre_and_the_linear_metre_are_two_different_units(): void
    {
        $m = new Unit('m');
        $ml = new Unit('ml');

        $this->assertFalse($m->equals($ml));
        $this->assertTrue(Quantity::of('5', $m)->equals(Quantity::of('5', $m)));

        $converter = new UnitConverter(new UnitCatalog(StandardUnits::all()));
        $this->assertFalse(Quantity::of('5', $m)->equals(Quantity::of('5', $ml)));
        $this->assertTrue($converter->convert(Quantity::of('5', $m), $ml)->equals(Quantity::of('5', $ml)));
    }

    public function test_no_item_specific_unit_is_in_the_standard_list(): void
    {
        $codes = array_map(fn ($d) => $d->unit->code, StandardUnits::all());

        $this->assertNotContains('roll', $codes);
        $this->assertNotContains('set', $codes);
    }
}
