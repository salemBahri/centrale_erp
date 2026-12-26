<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\PartyKind;
use App\Domain\Core\Parties\PartyProfile;
use App\Domain\Core\Parties\PartyType;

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
        public ?CustomerTerms $customerTerms = null,
        public ?string $paymentTerms = null,
    ) {}

    /** The columns only a supplier has. @return array<string, mixed> */
    public function supplierAttributes(PartyType $type): array
    {
        return $type === PartyType::Supplier
            ? ['payment_terms' => \App\Domain\Core\Parties\PartyFields::text('payment_terms', $this->paymentTerms, 150)]
            : [];
    }

    /** The columns only a customer has (empty for a supplier, or when no terms were given). @return array<string, mixed> */
    public function customerAttributes(PartyType $type): array
    {
        return $type === PartyType::Customer && $this->customerTerms !== null ? $this->customerTerms->attributes() : [];
    }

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
