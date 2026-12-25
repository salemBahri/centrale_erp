<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Exceptions\GuardFailed;
use App\Domain\Shared\Exceptions\InvalidTransition;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\StateMachine\StateMachine;
use App\Domain\Shared\StateMachine\TransitionContext;
use App\Domain\Shared\StateMachine\TransitionRule;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Shared\Support\DummyState as S;

final class StateMachineTest extends TestCase
{
    private function machine(): StateMachine
    {
        return new StateMachine([
            new TransitionRule(S::Draft, S::Active, permissions: ['x.activate', 'x.admin']),
            new TransitionRule(S::Active, S::Cancelled, permissions: ['x.cancel'], reasonRequired: true),
            new TransitionRule(S::Active, S::Done, requiredFacts: ['all_done']),
            new TransitionRule(S::Draft, S::Cancelled, reasonRequired: true, requiredFacts: ['ok']),
        ]);
    }

    /**
     * @param list<string> $permissions
     * @param array<string, bool> $facts
     */
    private function ctx(array $permissions = [], ?string $reason = null, array $facts = []): TransitionContext
    {
        return new TransitionContext($permissions, new DateTimeImmutable('2027-01-05 10:00:00'), 'u1', $reason, $facts);
    }

    public function test_allowed_transition_returns_a_history_entry(): void
    {
        $entry = $this->machine()->apply(S::Draft, S::Active, $this->ctx(['x.activate']));

        $this->assertSame(S::Draft, $entry->from);
        $this->assertSame(S::Active, $entry->to);
        $this->assertSame('u1', $entry->actorId);
        $this->assertSame(
            ['from' => 'draft', 'to' => 'active', 'at' => '2027-01-05T10:00:00+00:00', 'actor_id' => 'u1', 'reason' => null],
            $entry->toArray(),
        );
    }

    public function test_unknown_transition_is_rejected(): void
    {
        try {
            $this->machine()->apply(S::Done, S::Active, $this->ctx(['x.admin']));
            $this->fail('Expected InvalidTransition.');
        } catch (InvalidTransition $e) {
            $this->assertSame('INVALID_TRANSITION', $e->errorCode());
        }
    }

    public function test_permission_is_any_of(): void
    {
        $m = $this->machine();

        $this->assertSame(S::Active, $m->apply(S::Draft, S::Active, $this->ctx(['x.admin']))->to);

        $this->expectException(PermissionDenied::class);
        $m->apply(S::Draft, S::Active, $this->ctx(['other']));
    }

    public function test_empty_permission_list_means_no_permission_check(): void
    {
        $this->assertSame(S::Done, $this->machine()->apply(S::Active, S::Done, $this->ctx([], null, ['all_done' => true]))->to);
    }

    public function test_reason_is_required_and_blank_does_not_count(): void
    {
        foreach ([null, '', '   '] as $blank) {
            try {
                $this->machine()->apply(S::Active, S::Cancelled, $this->ctx(['x.cancel'], $blank));
                $this->fail('Expected ReasonRequired.');
            } catch (ReasonRequired $e) {
                $this->assertSame('REASON_REQUIRED', $e->errorCode());
            }
        }
    }

    public function test_reason_is_trimmed_in_history(): void
    {
        $entry = $this->machine()->apply(S::Active, S::Cancelled, $this->ctx(['x.cancel'], '  customer request '));

        $this->assertSame('customer request', $entry->reason);
    }

    public function test_missing_or_false_fact_blocks_the_transition(): void
    {
        $m = $this->machine();

        foreach ([[], ['all_done' => false]] as $facts) {
            try {
                $m->apply(S::Active, S::Done, $this->ctx([], null, $facts));
                $this->fail('Expected GuardFailed.');
            } catch (GuardFailed $e) {
                $this->assertSame('GUARD_FAILED', $e->errorCode());
                $this->assertSame('all_done', $e->context()['fact']);
            }
        }
    }

    public function test_check_order_is_permission_then_reason_then_facts(): void
    {
        $m = $this->machine();

        try {
            $m->apply(S::Active, S::Cancelled, $this->ctx());
            $this->fail('Expected PermissionDenied.');
        } catch (PermissionDenied) {
            $this->addToAssertionCount(1);
        }

        try {
            $m->apply(S::Active, S::Cancelled, $this->ctx(['x.cancel']));
            $this->fail('Expected ReasonRequired.');
        } catch (ReasonRequired) {
            $this->addToAssertionCount(1);
        }

        try {
            $m->apply(S::Draft, S::Cancelled, $this->ctx([], 'why'));
            $this->fail('Expected GuardFailed.');
        } catch (GuardFailed) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_can_transition_and_allowed_targets(): void
    {
        $m = $this->machine();

        $this->assertTrue($m->canTransition(S::Draft, S::Active));
        $this->assertFalse($m->canTransition(S::Done, S::Draft));
        $this->assertSame([S::Cancelled, S::Done], $m->allowedTargets(S::Active));
        $this->assertSame([], $m->allowedTargets(S::Done));
    }

    public function test_duplicate_rules_are_refused(): void
    {
        $this->expectException(LogicException::class);

        new StateMachine([
            new TransitionRule(S::Draft, S::Active),
            new TransitionRule(S::Draft, S::Active),
        ]);
    }
}
