<?php

namespace App\Actions\Core;

/** What a person fills in to add a unit. A new unit is never a base unit. */
final readonly class UnitDetails
{
    /** @param array<string, ?string> $names by language: ar, fr, en */
    public function __construct(
        public string $code,
        public string $category,
        public string $factorToBase,
        public array $names,
        public string $symbol,
        public bool $isActive = true,
        public int $decimals = 3,
    ) {}
}
