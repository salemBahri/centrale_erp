<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

final readonly class ConsumptionOverride
{
    /** @param list<string> $permissions permissions held by the actor requesting the override */
    public function __construct(
        public string $actorId,
        public string $reason,
        public array $permissions,
    ) {}
}
