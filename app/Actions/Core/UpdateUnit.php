<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Unit;
use App\Domain\Shared\Quantity\UnitCategory;
use App\Domain\Shared\Quantity\UnitDefinition;
use App\Domain\Shared\Quantity\UnitLabels;
use App\Domain\Shared\Quantity\UnitRules;
use App\Models\Core\UnitOfMeasure;
use App\Models\User;
use App\Support\Units\UnitUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Renames a unit, changes its symbol, switches it on or off and, while
 * nothing uses it, corrects its factor. The code and the category never change.
 */
final class UpdateUnit
{
    public function __construct(private readonly UnitUsage $usage) {}

    public function handle(User $actor, UnitOfMeasure $unit, UnitChanges $changes): UnitOfMeasure
    {
        Gate::forUser($actor)->authorize(Permission::UNITS_MANAGE);

        $labels = UnitLabels::of($unit->code, $changes->names, $changes->symbol);

        // A corrected factor must be a valid number before anything is compared with it.
        $candidate = $changes->factorToBase === null
            ? null
            : new UnitDefinition(new Unit($unit->code), UnitCategory::from($unit->category), $changes->factorToBase, false);

        $rules = new UnitRules();

        return DB::transaction(function () use ($unit, $changes, $labels, $rules, $candidate): UnitOfMeasure {
            $locked = UnitOfMeasure::query()->whereKey($unit->getKey())->lockForUpdate()->firstOrFail();

            if (!$changes->isActive && $locked->is_active) {
                $rules->assertCanSwitchOff($locked->code, $locked->isBase());
            }

            $factor = $locked->factor_to_base;

            if ($candidate !== null && !$rules->sameFactor($candidate->factorToBase, $factor)) {
                $rules->assertFactorChangeAllowed($locked->code, $locked->isBase(), $this->usage->total($locked));

                $factor = $candidate->factorToBase;
            }

            // MySQL keeps JSON keys in its own order: compare sorted so unchanged names are not "changed".
            $current = $locked->names;
            $incoming = $labels->names;
            ksort($current);
            ksort($incoming);

            if ($current !== $incoming) {
                $locked->names = $labels->names;
            }

            $locked->fill([
                'factor_to_base' => $factor,
                'symbol' => $labels->symbol,
                'decimals' => $changes->decimals ?? $locked->decimals,
                'is_active' => $changes->isActive,
            ])->save();

            return $locked;
        });
    }
}
