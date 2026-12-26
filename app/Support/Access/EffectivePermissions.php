<?php

namespace App\Support\Access;

use App\Domain\Shared\Permission;
use App\Models\User;
use ReflectionClass;

/**
 * The permissions a user holds through its roles, as the list the domain rules
 * and the interface work with. Only names that exist in Permission are listed.
 */
final class EffectivePermissions
{
    /** @return list<string> */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $held = $user->getAllPermissions()->pluck('name')->all();
        $known = array_filter((new ReflectionClass(Permission::class))->getConstants(), 'is_string');

        return array_values(array_intersect($known, $held));
    }
}
