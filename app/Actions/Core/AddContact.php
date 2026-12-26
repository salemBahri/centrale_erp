<?php

namespace App\Actions\Core;

use App\Models\Core\Contact;
use App\Models\Core\Party;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class AddContact
{
    public function handle(User $actor, Party $party, ContactDetails $details): Contact
    {
        Gate::forUser($actor)->authorize($party->partyType()->managePermission());

        $profile = $details->toProfile();

        return $party->contacts()->create([
            'name' => $profile->name,
            'role' => $profile->role,
            'phone' => $profile->phone,
            'email' => $profile->email,
            'is_active' => $details->isActive,
        ]);
    }
}
