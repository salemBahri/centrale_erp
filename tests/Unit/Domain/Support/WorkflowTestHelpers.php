<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Support;

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\StateMachine\TransitionContext;
use App\Domain\Shared\StateMachine\Workflow;
use DateTimeImmutable;
use UnitEnum;

trait WorkflowTestHelpers
{
    /**
     * @param list<string> $permissions
     * @param array<string, bool> $facts
     */
    protected function ctx(array $permissions = [], ?string $reason = null, array $facts = []): TransitionContext
    {
        return new TransitionContext($permissions, new DateTimeImmutable('2027-01-05 10:00:00'), 'u1', $reason, $facts);
    }

    protected function assertDomainError(string $code, callable $fn): void
    {
        try {
            $fn();
        } catch (DomainRuleException $e) {
            $this->assertSame($code, $e->errorCode());

            return;
        }

        $this->fail("Expected domain error {$code}.");
    }

    /**
     * Exhaustive check: exactly the listed pairs are allowed, every other
     * combination of the enum is rejected.
     *
     * @param class-string<UnitEnum> $enum
     * @param list<array{0: UnitEnum, 1: UnitEnum}> $allowed
     */
    protected function assertTransitionMatrix(Workflow $workflow, string $enum, array $allowed): void
    {
        $expected = [];

        foreach ($allowed as [$from, $to]) {
            $expected[$from->name . '>' . $to->name] = true;
        }

        $this->assertCount(count($allowed), $expected, 'Duplicate pair in the expected list.');

        foreach ($enum::cases() as $from) {
            foreach ($enum::cases() as $to) {
                $key = $from->name . '>' . $to->name;

                $this->assertSame(isset($expected[$key]), $workflow->canTransition($from, $to), "Unexpected result for {$key}");
            }
        }
    }

    /**
     * With every fact true the transition passes; with any single fact false
     * it fails with GUARD_FAILED naming that fact.
     *
     * @param list<string> $permissions
     * @param list<string> $facts
     */
    protected function assertEachFactIsRequired(Workflow $workflow, UnitEnum $from, UnitEnum $to, array $permissions, array $facts, ?string $reason = null): void
    {
        $all = array_fill_keys($facts, true);

        $this->assertSame($to, $workflow->apply($from, $to, $this->ctx($permissions, $reason, $all))->to);

        foreach ($facts as $fact) {
            $partial = $all;
            $partial[$fact] = false;

            try {
                $workflow->apply($from, $to, $this->ctx($permissions, $reason, $partial));
                $this->fail("Expected '{$fact}' to be required.");
            } catch (GuardFailed $e) {
                $this->assertSame($fact, $e->context()['fact']);
            }
        }
    }
}
