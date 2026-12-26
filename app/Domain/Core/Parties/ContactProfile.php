<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** A person to talk to at a customer or a supplier. */
final readonly class ContactProfile
{
    private function __construct(
        public string $name,
        public ?string $role,
        public ?string $phone,
        public ?string $email,
    ) {}

    public static function of(string $name, ?string $role = null, ?string $phone = null, ?string $email = null): self
    {
        return new self(
            PartyFields::name('name', $name),
            PartyFields::text('role', $role, 100),
            PartyFields::phone('phone', $phone),
            PartyFields::email('email', $email),
        );
    }
}
