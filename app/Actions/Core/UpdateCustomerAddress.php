<?php

namespace App\Actions\Core;

use App\Domain\Shared\Permission;
use App\Models\Core\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Changes an address of a customer, or switches it off. It is never deleted. */
final class UpdateCustomerAddress
{
    public function handle(User $actor, CustomerAddress $address, AddressDetails $details): CustomerAddress
    {
        Gate::forUser($actor)->authorize(Permission::CUSTOMERS_MANAGE);

        $attributes = $details->attributes();

        return DB::transaction(function () use ($address, $attributes): CustomerAddress {
            $locked = CustomerAddress::query()->whereKey($address->getKey())->lockForUpdate()->firstOrFail();

            if ($attributes['is_default']) {
                CustomerAddress::query()
                    ->where('customer_id', $locked->customer_id)
                    ->where('kind', $attributes['kind'])
                    ->where('is_default', true)
                    ->where('id', '!=', $locked->id)
                    ->update(['is_default' => false]);
            }

            $locked->fill($attributes)->save();

            return $locked;
        });
    }
}
