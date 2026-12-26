<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\PartyFields;
use App\Domain\Core\Parties\PartyType;
use App\Models\Core\Supplier;
use App\Models\Core\SupplierRating;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** Gives a supplier from 1 to 5 stars. Each rating is kept with who gave it and when; the latest one is the current rating. */
final class RateSupplier
{
    public function handle(User $actor, Supplier $supplier, int $stars, ?string $note = null): SupplierRating
    {
        Gate::forUser($actor)->authorize(PartyType::Supplier->managePermission());

        if ($stars < 1 || $stars > 5) {
            throw new InvalidArgumentException('A rating is from 1 to 5 stars.');
        }

        return $supplier->ratings()->create([
            'stars' => $stars,
            'note' => PartyFields::text('note', $note, 255),
            'rated_by' => $actor->id,
        ]);
    }
}
