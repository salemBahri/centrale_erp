<?php

namespace App\Actions\Core;

/** What can change on an existing unit. A null factor means "leave it as it is". */
final readonly class UnitChanges
{
    /** @param array<string, ?string> $names by language: ar, fr, en */
    public function __construct(
        public array $names,
        public string $symbol,
        public bool $isActive,
        public ?string $factorToBase = null,
        public ?int $decimals = null,
    ) {}
}
