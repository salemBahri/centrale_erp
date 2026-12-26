<?php

namespace App\Support\Units;

use App\Models\Core\UnitOfMeasure;
use App\Models\Inventory\Item;

/**
 * How many things use a unit. Today only items do; every context that
 * starts to refer to units (stock, purchase lines...) adds its count here,
 * so the rule "a unit in use keeps its factor" stays in one place.
 */
final class UnitUsage
{
    public function itemCount(UnitOfMeasure $unit): int
    {
        return Item::where('unit_id', $unit->id)->count();
    }

    public function total(UnitOfMeasure $unit): int
    {
        return $this->itemCount($unit);
    }
}
