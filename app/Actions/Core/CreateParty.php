<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Core\Parties\PartyType;
use App\Models\Core\Customer;
use App\Models\Core\Party;
use App\Models\Core\Supplier;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Creates a customer or a supplier with the next code of its list. All the
 * checks come before a number is taken, so a refused entry never uses one up.
 */
final class CreateParty
{
    public function __construct(
        private readonly DatabaseSettings $settings,
        private readonly NextSequenceValue $sequences,
    ) {}

    public function handle(User $actor, PartyType $type, PartyDetails $details): Party
    {
        Gate::forUser($actor)->authorize($type->managePermission());

        $profile = $details->toProfile();
        $format = PartyCodeFormat::forType($type, $this->settings);

        return DB::transaction(function () use ($type, $profile, $format, $details): Party {
            $sequence = $this->sequences->handle($format->sequenceKey());

            $party = $type === PartyType::Customer ? new Customer() : new Supplier();

            $party->fill([
                'code' => $format->code($sequence),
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
            ])->fill($details->customerAttributes($type))->fill($details->supplierAttributes($type))->save();

            return $party;
        });
    }
}
