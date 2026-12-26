<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** Everything about a customer or a supplier that a person types in, checked and cleaned. */
final readonly class PartyProfile
{
    private function __construct(
        public string $name,
        public PartyKind $kind,
        public ?string $phone,
        public ?string $email,
        public ?string $addressLine,
        public ?string $city,
        public ?string $governorate,
        public ?string $country,
        public ?string $taxId,
        public ?string $notes,
    ) {}

    public static function of(
        string $name,
        PartyKind $kind,
        ?string $phone = null,
        ?string $email = null,
        ?string $addressLine = null,
        ?string $city = null,
        ?string $governorate = null,
        ?string $country = null,
        ?string $taxId = null,
        ?string $notes = null,
    ): self {
        return new self(
            PartyFields::name('name', $name),
            $kind,
            PartyFields::phone('phone', $phone),
            PartyFields::email('email', $email),
            PartyFields::text('address_line', $addressLine, 150),
            PartyFields::text('city', $city, 100),
            PartyFields::text('governorate', $governorate, 100),
            PartyFields::country('country', $country),
            PartyFields::taxId('tax_id', $taxId),
            PartyFields::text('notes', $notes, 2000),
        );
    }
}
