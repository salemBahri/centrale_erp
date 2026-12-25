<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Manufacturing\Enums\BomVersionStatus as V;
use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Manufacturing\Exceptions\BomBindingLocked;
use App\Domain\Manufacturing\Exceptions\BomVersionImmutable;
use App\Domain\Manufacturing\Exceptions\BomVersionNotApproved;
use App\Domain\Manufacturing\Rules\BomVersionRules as R;
use App\Domain\Manufacturing\Workflows\BomVersionWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class BomVersionRulesTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_only_a_draft_version_is_editable(): void
    {
        R::assertEditable(V::Draft);
        $this->addToAssertionCount(1);

        foreach ([V::Approved, V::Archived] as $status) {
            $this->assertDomainError(BomVersionImmutable::CODE, fn () => R::assertEditable($status));
        }
    }

    public function test_next_version_number(): void
    {
        $this->assertSame(1, R::nextVersionNumber([]));
        $this->assertSame(4, R::nextVersionNumber([1, 2, 3]));
        $this->assertSame(4, R::nextVersionNumber([3, 1]));
    }

    public function test_an_of_before_planning_may_pick_an_approved_version(): void
    {
        $this->assertSame(2, R::versionForOf(O::Confirmed, null, 2, V::Approved));
        $this->assertSame(3, R::versionForOf(O::Confirmed, 2, 3, V::Approved));
    }

    public function test_only_approved_versions_can_be_chosen(): void
    {
        foreach ([V::Draft, V::Archived] as $status) {
            $this->assertDomainError(BomVersionNotApproved::CODE, fn () => R::versionForOf(O::Confirmed, null, 2, $status));
        }
    }

    public function test_a_planned_of_keeps_its_version_even_if_it_is_archived_later(): void
    {
        $this->assertSame(1, R::versionForOf(O::Planned, 1, 1, V::Archived));
        $this->assertSame(1, R::versionForOf(O::Planned, 1, 1, V::Approved));
    }

    public function test_a_planned_or_later_of_cannot_switch_version(): void
    {
        foreach ([O::Planned, O::InProgress, O::Blocked, O::Completed, O::Closed, O::Cancelled] as $status) {
            $this->assertDomainError(BomBindingLocked::CODE, fn () => R::versionForOf($status, 1, 2, V::Approved));
        }

        $this->assertDomainError(BomBindingLocked::CODE, fn () => R::versionForOf(O::Planned, null, 2, V::Approved));
    }

    public function test_a_change_during_production_creates_a_new_version_and_the_running_of_keeps_the_old_one(): void
    {
        $existing = [1, 2];
        $newVersion = R::nextVersionNumber($existing);

        $this->assertSame(3, $newVersion);
        $this->assertSame(2, R::versionForOf(O::InProgress, 2, 2, V::Approved));
        $this->assertDomainError(BomBindingLocked::CODE, fn () => R::versionForOf(O::InProgress, 2, $newVersion, V::Approved));
        $this->assertSame($newVersion, R::versionForOf(O::Confirmed, null, $newVersion, V::Approved));
    }

    public function test_bom_version_workflow_matrix_and_guards(): void
    {
        $w = new BomVersionWorkflow();

        $this->assertTransitionMatrix($w, V::class, [[V::Draft, V::Approved], [V::Approved, V::Archived]]);
        $this->assertEachFactIsRequired($w, V::Draft, V::Approved, [Permission::BOM_APPROVE], [BomVersionWorkflow::FACT_HAS_LINES]);
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(V::Draft, V::Approved, $this->ctx([Permission::OF_PLAN], null, ['has_lines' => true])));
        $this->assertSame([], $w->allowedTargets(V::Archived));
    }

    public function test_version_status_flags(): void
    {
        $this->assertTrue(V::Draft->isEditable());
        $this->assertFalse(V::Approved->isEditable());
        $this->assertTrue(V::Approved->isUsableForPlanning());
        $this->assertFalse(V::Archived->isUsableForPlanning());
    }
}
