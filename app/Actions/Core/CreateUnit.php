<?php

namespace App\Actions\Core;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCatalog;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Domain\Shared\Quantity\UnitDefinition;
use App\Domain\Shared\Quantity\UnitLabels;
use App\Models\Core\UnitOfMeasure;
use App\Models\User;
use App\Support\Units\DatabaseUnitCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Adds a unit to the catalog. The standard units come with the system; a new
 * one is measured against the base unit of its category and is never a base
 * unit itself.
 */
final class CreateUnit
{
    public function __construct(private readonly DatabaseUnitCatalog $catalog) {}

    public function handle(User $actor, UnitDetails $details): UnitOfMeasure
    {
        Gate::forUser($actor)->authorize(Permission::UNITS_MANAGE);

        $unit = new Unit($details->code);
        $category = UnitCategory::tryFrom($details->category)
            ?? throw InvalidUnitDefinition::noBase($details->category);
        $definition = new UnitDefinition($unit, $category, $details->factorToBase, false);
        $labels = UnitLabels::of($unit->code, $details->names, $details->symbol);

        return DB::transaction(function () use ($unit, $definition, $labels, $details): UnitOfMeasure {
            if (UnitOfMeasure::where('code', $unit->code)->lockForUpdate()->exists()) {
                throw InvalidUnitDefinition::duplicate($unit->code);
            }

            // The catalog with the new unit must still be consistent.
            new UnitCatalog([...$this->catalog->catalog()->all(), $definition]);

            return UnitOfMeasure::create([
                'code' => $unit->code,
                'category' => $definition->category->value,
                'factor_to_base' => $definition->factorToBase,
                'base_category' => null,
                'symbol' => $labels->symbol,
                'decimals' => $details->decimals,
                'names' => $labels->names,
                'is_active' => $details->isActive,
            ]);
        });
    }
}
