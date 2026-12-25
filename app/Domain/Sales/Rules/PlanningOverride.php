<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

final readonly class PlanningOverride
{
    /** @param list<string> $permissions permissions held by the actor requesting the override */
    public function __construct(
        public string $actorId,
        public string $reason,
        public array $permissions,
    ) {}
}
