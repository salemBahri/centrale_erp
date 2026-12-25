<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use UnitEnum;

final readonly class TransitionRule
{
    /**
     * @param list<string> $permissions   any-of; an empty list means no permission check
     * @param list<string> $requiredFacts names of facts that must be exactly true in the context
     */
    public function __construct(
        public UnitEnum $from,
        public UnitEnum $to,
        public array $permissions = [],
        public bool $reasonRequired = false,
        public array $requiredFacts = [],
    ) {}
}
