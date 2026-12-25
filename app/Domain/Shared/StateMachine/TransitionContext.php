<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use DateTimeImmutable;

final readonly class TransitionContext
{
    /**
     * @param list<string>         $permissions permissions held by the actor
     * @param array<string, bool>  $facts       facts computed by the caller (e.g. all_components_available)
     */
    public function __construct(
        public array $permissions,
        public DateTimeImmutable $at,
        public ?string $actorId = null,
        public ?string $reason = null,
        public array $facts = [],
    ) {}

    /** @param list<string> $anyOf */
    public function hasAnyPermission(array $anyOf): bool
    {
        return array_intersect($anyOf, $this->permissions) !== [];
    }

    public function hasReason(): bool
    {
        return $this->reason !== null && trim($this->reason) !== '';
    }

    public function fact(string $name): bool
    {
        return ($this->facts[$name] ?? false) === true;
    }
}
