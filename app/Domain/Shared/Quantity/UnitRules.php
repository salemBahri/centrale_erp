<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

use App\Domain\Shared\Exceptions\InvalidUnitDefinition;
use App\Domain\Shared\Exceptions\UnitInUse;

/**
 * What may change on a unit once it exists. The code and the category never
 * change. The factor of the base unit is always 1, and the factor of any
 * other unit cannot change once something uses it (a quantity counted with
 * the old factor would silently change its meaning). A base unit cannot be
 * switched off: the other units of its category are measured against it.
 */
final class UnitRules
{
    public function assertFactorChangeAllowed(string $code, bool $isBase, int $itemsUsingIt): void
    {
        if ($isBase) {
            throw InvalidUnitDefinition::baseFactor($code);
        }

        if ($itemsUsingIt > 0) {
            throw UnitInUse::forFactor($code, $itemsUsingIt);
        }
    }

    public function assertCanSwitchOff(string $code, bool $isBase): void
    {
        if ($isBase) {
            throw InvalidUnitDefinition::baseUnitInactive($code);
        }
    }

    /** Whether two factors written differently are the same number (0.01 and 0.01000000). */
    public function sameFactor(string $a, string $b): bool
    {
        return bccomp($a, $b, 8) === 0;
    }
}
