<?php

namespace App\Actions\Core;

use App\Domain\Core\Parties\ContactProfile;

final readonly class ContactDetails
{
    public function __construct(
        public string $name,
        public ?string $role = null,
        public ?string $phone = null,
        public ?string $email = null,
        public bool $isActive = true,
    ) {}

    public function toProfile(): ContactProfile
    {
        return ContactProfile::of($this->name, $this->role, $this->phone, $this->email);
    }
}
