<?php

namespace App\Actions\Core;

use App\Models\Core\Contact;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Changes a contact, or switches it off when the person has left. The person stays with the party they belong to. */
final class UpdateContact
{
    public function handle(User $actor, Contact $contact, ContactDetails $details): Contact
    {
        Gate::forUser($actor)->authorize($contact->contactable->partyType()->managePermission());

        $profile = $details->toProfile();

        $contact->fill([
            'name' => $profile->name,
            'role' => $profile->role,
            'phone' => $profile->phone,
            'email' => $profile->email,
            'is_active' => $details->isActive,
        ])->save();

        return $contact;
    }
}
