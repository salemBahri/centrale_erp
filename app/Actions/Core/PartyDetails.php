<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyProfile;

/** What a person fills in for a customer or a supplier. Empty text means "not given". */
final readonly class PartyDetails
{
    public function __construct(
        public string $name,
        public PartyKind $kind = PartyKind::Company,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $addressLine = null,
        public ?string $city = null,
        public ?string $governorate = null,
        public ?string $country = null,
        public ?string $taxId = null,
        public ?string $notes = null,
        public bool $isActive = true,
    ) {}

    public function toProfile(): PartyProfile
    {
        return PartyProfile::of(
            $this->name,
            $this->kind,
            $this->phone,
            $this->email,
            $this->addressLine,
            $this->city,
            $this->governorate,
            $this->country,
            $this->taxId,
            $this->notes,
        );
    }
}
