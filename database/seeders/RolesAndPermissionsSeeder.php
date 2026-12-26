<?php

namespace Database\Seeders;

use App\Domain\Shared\Permission;
use App\Support\Access\RoleMatrix;
use Illuminate\Database\Seeder;
use ReflectionClass;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'web';

    /**
     * Makes the roles and permissions match the code: App\Domain\Shared\Permission
     * lists the permissions, App\Support\Access\RoleMatrix says who holds what.
     * Safe to run again: nothing is duplicated, and a role always ends up with
     * exactly the permissions of the matrix.
     */
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::permissionNames() as $name) {
            PermissionModel::findOrCreate($name, self::GUARD);
        }

        foreach (RoleMatrix::all() as $roleName => $permissions) {
            Role::findOrCreate($roleName, self::GUARD)->syncPermissions($permissions);
        }

        $registrar->forgetCachedPermissions();
    }

    /** @return list<string> */
    public static function permissionNames(): array
    {
        return array_values(array_filter(
            (new ReflectionClass(Permission::class))->getConstants(),
            'is_string',
        ));
    }
}
