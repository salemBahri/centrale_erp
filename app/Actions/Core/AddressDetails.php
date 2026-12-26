<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\AddressKind;
use App\Domain\Core\Parties\PartyFields;

/** What a person fills in for an address of a customer. Empty optional text means "not given". */
final readonly class AddressDetails
{
    public function __construct(
        public AddressKind $kind,
        public string $addressLine,
        public ?string $label = null,
        public ?string $city = null,
        public ?string $governorate = null,
        public ?string $country = null,
        public bool $isDefault = false,
        public bool $isActive = true,
    ) {}

    /** @return array<string, mixed> */
    public function attributes(): array
    {
        return [
            'kind' => $this->kind,
            'label' => PartyFields::text('label', $this->label, 100),
            'address_line' => PartyFields::name('address_line', $this->addressLine),
            'city' => PartyFields::text('city', $this->city, 100),
            'governorate' => PartyFields::text('governorate', $this->governorate, 100),
            'country' => PartyFields::country('country', $this->country),
            'is_default' => $this->isDefault,
            'is_active' => $this->isActive,
        ];
    }
}
