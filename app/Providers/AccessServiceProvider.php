<?php

namespace App\Providers;

use App\Domain\Shared\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * TEMPORARY (phase 1). Until roles and permissions exist:
 * - the seeded administrator holds every management permission and may see costs;
 * - any signed-in user may look at items, units and warehouses;
 *   customers and suppliers (names, phones, e-mails) are for the administrator only.
 * The permissions phase replaces this provider with permission-based gates.
 */
class AccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $isAdministrator = static function (User $user): bool {
            $admin = config('rabt.admin.email');

            return filled($admin) && strcasecmp($user->email, (string) $admin) === 0;
        };

        foreach ([
            Permission::SETTINGS_MANAGE,
            Permission::ITEMS_MANAGE,
            Permission::WAREHOUSES_MANAGE,
            Permission::CUSTOMERS_MANAGE,
            Permission::SUPPLIERS_MANAGE,
            Permission::COSTS_VIEW,
            Permission::UNITS_MANAGE,
            Permission::CUSTOMERS_VIEW,
            Permission::SUPPLIERS_VIEW,
        ] as $permission) {
            Gate::define($permission, $isAdministrator);
        }

        Gate::define(Permission::ITEMS_VIEW, static fn (User $user): bool => true);
        Gate::define(Permission::UNITS_VIEW, static fn (User $user): bool => true);
        Gate::define(Permission::WAREHOUSES_VIEW, static fn (User $user): bool => true);
    }
}
