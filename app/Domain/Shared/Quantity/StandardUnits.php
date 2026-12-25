<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

/**
 * The units the system starts with. Conversions that depend on the item
 * (a roll of 50 m, a set of 4 chairs) are not here: they belong to the item
 * and come with purchasing.
 */
final class StandardUnits
{
    private function __construct() {}

    /** @return list<UnitDefinition> */
    public static function all(): array
    {
        $unit = static fn (string $code, UnitCategory $category, string $factor = '1', bool $base = false): UnitDefinition
            => new UnitDefinition(new Unit($code), $category, $factor, $base);

        return [
            $unit('pce', UnitCategory::Count, '1', true),
            $unit('m', UnitCategory::Length, '1', true),
            $unit('ml', UnitCategory::Length, '1'),
            $unit('cm', UnitCategory::Length, '0.01'),
            $unit('mm', UnitCategory::Length, '0.001'),
            $unit('m2', UnitCategory::Area, '1', true),
            $unit('m3', UnitCategory::Volume, '1', true),
            $unit('l', UnitCategory::Volume, '0.001'),
            $unit('kg', UnitCategory::Mass, '1', true),
            $unit('g', UnitCategory::Mass, '0.001'),
        ];
    }
}
