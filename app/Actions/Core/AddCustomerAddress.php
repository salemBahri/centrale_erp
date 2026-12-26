<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\Customer;
use App\Models\Core\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Adds an address to a customer. A customer has at most one default address of each kind. */
final class AddCustomerAddress
{
    public function handle(User $actor, Customer $customer, AddressDetails $details): CustomerAddress
    {
        Gate::forUser($actor)->authorize(Permission::CUSTOMERS_MANAGE);

        $attributes = $details->attributes();

        return DB::transaction(function () use ($customer, $attributes): CustomerAddress {
            if ($attributes['is_default']) {
                $customer->addresses()->where('kind', $attributes['kind'])->where('is_default', true)->update(['is_default' => false]);
            }

            return $customer->addresses()->create($attributes);
        });
    }
}
