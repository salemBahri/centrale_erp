<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use UnitEnum;

/**
 * Base for the concrete workflows. A workflow only declares its rules;
 * validation lives in StateMachine. Transitions marked "system" in the
 * rules have an empty permission list: they are emitted by actions, and
 * the action itself is protected by a policy.
 */
abstract class Workflow
{
    private ?StateMachine $machine = null;

    /** @return list<TransitionRule> */
    abstract public static function rules(): array;

    public function apply(UnitEnum $from, UnitEnum $to, TransitionContext $context): HistoryEntry
    {
        return $this->machine()->apply($from, $to, $context);
    }

    public function canTransition(UnitEnum $from, UnitEnum $to): bool
    {
        return $this->machine()->canTransition($from, $to);
    }

    /** @return list<UnitEnum> */
    public function allowedTargets(UnitEnum $from): array
    {
        return $this->machine()->allowedTargets($from);
    }

    private function machine(): StateMachine
    {
        return $this->machine ??= new StateMachine(static::rules());
    }
}
