<?php

namespace App\Support\Access;

use App\Domain\Shared\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use ReflectionClass;

/**
 * The permissions a user holds, as the list the domain rules and the
 * interface work with. For now it asks the gates; the permissions phase
 * replaces the source, not the callers.
 */
final class EffectivePermissions
{
    /** @return list<string> */
    public static function for(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $gate = Gate::forUser($user);
        $granted = [];

        foreach ((new ReflectionClass(Permission::class))->getConstants() as $permission) {
            if (is_string($permission) && $gate->allows($permission)) {
                $granted[] = $permission;
            }
        }

        return $granted;
    }
}
