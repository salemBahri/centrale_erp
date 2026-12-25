<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;

/**
 * A unit and how it relates to the base unit of its category:
 * 1 unit = factorToBase base units (1 cm = 0.01 m). The base unit of a
 * category always has factor 1. Other units may also have factor 1: the
 * linear metre (ml) is a separate unit from the metre (m) on purpose, so a
 * quantity of fabric is never added to a quantity of boards by accident.
 */
final readonly class UnitDefinition
{
    public function __construct(
        public Unit $unit,
        public UnitCategory $category,
        public string $factorToBase,
        public bool $isBase = false,
    ) {
        if (preg_match('/^\d+(\.\d{1,8})?$/', $factorToBase) !== 1 || bccomp($factorToBase, '0', 8) <= 0) {
            throw InvalidUnitDefinition::badFactor($unit->code, $factorToBase);
        }

        if ($isBase && bccomp($factorToBase, '1', 8) !== 0) {
            throw InvalidUnitDefinition::baseFactor($unit->code);
        }
    }
}
