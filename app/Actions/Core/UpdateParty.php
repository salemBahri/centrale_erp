<?php

namespace App\Actions\Core;

use App\Models\Core\Party;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Changes what can change on a customer or a supplier. The code never does. */
final class UpdateParty
{
    public function handle(User $actor, Party $party, PartyDetails $details): Party
    {
        Gate::forUser($actor)->authorize($party->partyType()->managePermission());

        $profile = $details->toProfile();

        return DB::transaction(function () use ($party, $profile, $details): Party {
            $locked = $party::query()->whereKey($party->getKey())->lockForUpdate()->firstOrFail();

            $locked->fill([
                'name' => $profile->name,
                'kind' => $profile->kind,
                'phone' => $profile->phone,
                'email' => $profile->email,
                'address_line' => $profile->addressLine,
                'city' => $profile->city,
                'governorate' => $profile->governorate,
                'country' => $profile->country,
                'tax_id' => $profile->taxId,
                'notes' => $profile->notes,
                'is_active' => $details->isActive,
            ])->fill($details->customerAttributes($locked->partyType()))->fill($details->supplierAttributes($locked->partyType()))->save();

            return $locked;
        });
    }
}
