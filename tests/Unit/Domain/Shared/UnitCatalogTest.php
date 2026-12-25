<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Exceptions\UnknownUnit;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCatalog;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Domain\Shared\Quantity\UnitDefinition;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class UnitCatalogTest extends TestCase
{
    use WorkflowTestHelpers;

    private function def(string $code, UnitCategory $category, string $factor = '1', bool $base = false): UnitDefinition
    {
        return new UnitDefinition(new Unit($code), $category, $factor, $base);
    }

    private function lengths(): UnitCatalog
    {
        return new UnitCatalog([
            $this->def('m', UnitCategory::Length, '1', true),
            $this->def('cm', UnitCategory::Length, '0.01'),
            $this->def('kg', UnitCategory::Mass, '1', true),
        ]);
    }

    public function test_it_finds_units_by_code_in_any_case(): void
    {
        $catalog = $this->lengths();

        $this->assertTrue($catalog->has(new Unit('cm')));
        $this->assertTrue($catalog->has(new Unit('CM')));
        $this->assertFalse($catalog->has(new Unit('mm')));
        $this->assertSame('0.01', $catalog->get(new Unit('cm'))->factorToBase);
        $this->assertNull($catalog->find(new Unit('mm')));
    }

    public function test_asking_for_an_unknown_unit_is_refused(): void
    {
        $this->assertDomainError(UnknownUnit::CODE, fn () => $this->lengths()->get(new Unit('mm')));
    }

    public function test_it_lists_units_in_the_order_given_and_by_category(): void
    {
        $catalog = $this->lengths();

        $this->assertSame(['m', 'cm', 'kg'], array_map(fn ($d) => $d->unit->code, $catalog->all()));
        $this->assertSame(['m', 'cm'], array_map(fn ($d) => $d->unit->code, $catalog->inCategory(UnitCategory::Length)));
        $this->assertSame([], $catalog->inCategory(UnitCategory::Area));
    }

    public function test_an_empty_catalog_is_valid(): void
    {
        $this->assertSame([], (new UnitCatalog([]))->all());
    }

    public function test_a_code_cannot_be_defined_twice(): void
    {
        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => new UnitCatalog([
            $this->def('m', UnitCategory::Length, '1', true),
            $this->def('m', UnitCategory::Length),
        ]));
    }

    public function test_a_category_with_units_needs_a_base_unit(): void
    {
        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => new UnitCatalog([
            $this->def('cm', UnitCategory::Length, '0.01'),
        ]));
    }

    public function test_a_category_cannot_have_two_base_units(): void
    {
        $this->assertDomainError(InvalidUnitDefinition::CODE, fn () => new UnitCatalog([
            $this->def('m', UnitCategory::Length, '1', true),
            $this->def('ml', UnitCategory::Length, '1', true),
        ]));
    }

    public function test_the_reason_is_reported(): void
    {
        try {
            new UnitCatalog([$this->def('cm', UnitCategory::Length, '0.01')]);
            $this->fail('Expected a refusal.');
        } catch (InvalidUnitDefinition $e) {
            $this->assertSame('no_base', $e->context()['reason']);
            $this->assertSame('length', $e->context()['category']);
        }
    }
}
