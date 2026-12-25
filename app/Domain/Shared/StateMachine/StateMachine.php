<?php

declare(strict_types=1);

namespace App\Domain\Shared\StateMachine;

use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\Exceptions\InvalidTransition;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use LogicException;
use UnitEnum;

/**
 * Check order in apply(): transition exists -> permission -> reason -> facts.
 * It validates only; the caller persists the state and the HistoryEntry.
 */
final class StateMachine
{
    /** @param list<TransitionRule> $rules */
    public function __construct(private readonly array $rules)
    {
        $seen = [];

        foreach ($rules as $rule) {
            $key = $rule->from::class . '::' . $rule->from->name . '>' . $rule->to::class . '::' . $rule->to->name;

            if (isset($seen[$key])) {
                throw new LogicException("Duplicate transition rule {$key}.");
            }

            $seen[$key] = true;
        }
    }

    public function canTransition(UnitEnum $from, UnitEnum $to): bool
    {
        return $this->ruleFor($from, $to) !== null;
    }

    /** @return list<UnitEnum> */
    public function allowedTargets(UnitEnum $from): array
    {
        $targets = [];

        foreach ($this->rules as $rule) {
            if ($rule->from === $from) {
                $targets[] = $rule->to;
            }
        }

        return $targets;
    }

    public function apply(UnitEnum $from, UnitEnum $to, TransitionContext $context): HistoryEntry
    {
        $rule = $this->ruleFor($from, $to) ?? throw InvalidTransition::between($from, $to);

        if ($rule->permissions !== [] && !$context->hasAnyPermission($rule->permissions)) {
            throw PermissionDenied::forTransition($from, $to, $rule->permissions);
        }

        if ($rule->reasonRequired && !$context->hasReason()) {
            throw ReasonRequired::forTransition($from, $to);
        }

        foreach ($rule->requiredFacts as $fact) {
            if (!$context->fact($fact)) {
                throw GuardFailed::forFact($fact, $from, $to);
            }
        }

        return new HistoryEntry(
            $from,
            $to,
            $context->at,
            $context->actorId,
            $context->hasReason() ? trim((string) $context->reason) : null,
        );
    }

    private function ruleFor(UnitEnum $from, UnitEnum $to): ?TransitionRule
    {
        foreach ($this->rules as $rule) {
            if ($rule->from === $from && $rule->to === $to) {
                return $rule;
            }
        }

        return null;
    }
}
