<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Quality;

use App\Domain\Quality\Enums\NonConformityStatus as S;
use App\Domain\Quality\Workflows\NonConformityWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class NonConformityWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new NonConformityWorkflow(), S::class, [
            [S::Open, S::Investigating],
            [S::Investigating, S::Resolved],
            [S::Resolved, S::Closed],
        ]);
    }

    public function test_each_step_has_its_own_permission(): void
    {
        $w = new NonConformityWorkflow();

        $this->assertSame(S::Investigating, $w->apply(S::Open, S::Investigating, $this->ctx([Permission::NC_INVESTIGATE]))->to);
        $this->assertSame(S::Closed, $w->apply(S::Resolved, S::Closed, $this->ctx([Permission::NC_CLOSE]))->to);
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Resolved, S::Closed, $this->ctx([Permission::NC_RESOLVE])));
    }

    public function test_resolving_requires_the_resolution_text(): void
    {
        $w = new NonConformityWorkflow();

        $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply(S::Investigating, S::Resolved, $this->ctx([Permission::NC_RESOLVE])));

        $entry = $w->apply(S::Investigating, S::Resolved, $this->ctx([Permission::NC_RESOLVE], 'frame re-cut'));
        $this->assertSame('frame re-cut', $entry->reason);
    }

    public function test_only_a_closed_nc_stops_blocking(): void
    {
        $this->assertTrue(S::Open->isOpen());
        $this->assertTrue(S::Investigating->isOpen());
        $this->assertTrue(S::Resolved->isOpen());
        $this->assertFalse(S::Closed->isOpen());
        $this->assertSame([], (new NonConformityWorkflow())->allowedTargets(S::Closed));
    }
}
