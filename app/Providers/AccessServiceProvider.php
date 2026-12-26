<?php

namespace App\Providers;

use App\Domain\Shared\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * TEMPORARY (phase 1). Until roles and permissions exist, the only account
 * allowed to manage settings, items, warehouses, customers and suppliers is the seeded administrator. The
 * permissions phase replaces this provider with permission-based gates.
 */
class AccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([
            Permission::SETTINGS_MANAGE,
            Permission::ITEMS_MANAGE,
            Permission::WAREHOUSES_MANAGE,
            Permission::CUSTOMERS_MANAGE,
            Permission::SUPPLIERS_MANAGE,
        ] as $permission) {
            Gate::define($permission, function (User $user): bool {
                $admin = config('rabt.admin.email');

                return filled($admin) && strcasecmp($user->email, (string) $admin) === 0;
            });
        }
    }
}
