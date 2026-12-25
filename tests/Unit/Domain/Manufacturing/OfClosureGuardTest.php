<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Manufacturing\Enums\ClosureBlocker as B;
use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Manufacturing\Exceptions\OfClosureBlocked;
use App\Domain\Manufacturing\Rules\OfClosureGuard;
use App\Domain\Manufacturing\Rules\OfClosureInput;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OfClosureGuardTest extends TestCase
{
    use WorkflowTestHelpers;

    private function input(O $status = O::Completed, bool $packaging = true, bool $nc = false): OfClosureInput
    {
        return new OfClosureInput(10, 500, Quantity::of('1', new Unit('pcs')), $status, $packaging, $nc);
    }

    public function test_a_completed_of_with_a_passed_packaging_check_and_no_open_nc_can_close(): void
    {
        $d = (new OfClosureGuard())->evaluate($this->input());

        $this->assertTrue($d->canClose());
        $this->assertFalse($d->alreadyClosed);
        $this->assertSame([], $d->blockers);
        $this->assertSame(['no_open_nonconformity' => true, 'packaging_check_passed' => true], $d->facts());
    }

    public function test_an_open_non_conformity_blocks_closure(): void
    {
        $d = (new OfClosureGuard())->evaluate($this->input(O::Completed, true, true));

        $this->assertFalse($d->canClose());
        $this->assertSame([B::OpenNonConformity], $d->blockers);
        $this->assertFalse($d->facts()['no_open_nonconformity']);
        $this->assertDomainError(OfClosureBlocked::CODE, fn () => $d->assertCanClose());
    }

    public function test_closure_is_blocked_before_the_packaging_check_passes(): void
    {
        $d = (new OfClosureGuard())->evaluate($this->input(O::Completed, false));

        $this->assertSame([B::PackagingCheckNotPassed], $d->blockers);
        $this->assertFalse($d->facts()['packaging_check_passed']);
    }

    public function test_every_blocker_is_reported_together(): void
    {
        $d = (new OfClosureGuard())->evaluate($this->input(O::Blocked, false, true));

        $this->assertSame([B::NotCompleted, B::OpenNonConformity, B::PackagingCheckNotPassed], $d->blockers);
    }

    public function test_only_a_completed_of_can_close(): void
    {
        foreach ([O::Draft, O::Confirmed, O::Planned, O::InProgress, O::Blocked] as $status) {
            $this->assertSame([B::NotCompleted], (new OfClosureGuard())->evaluate($this->input($status))->blockers);
        }

        $this->assertSame([B::OfCancelled], (new OfClosureGuard())->evaluate($this->input(O::Cancelled))->blockers);
    }

    public function test_an_already_closed_of_is_an_idempotent_no_op(): void
    {
        foreach ([$this->input(O::Closed), $this->input(O::Closed, false, true)] as $input) {
            $d = (new OfClosureGuard())->evaluate($input);

            $this->assertTrue($d->alreadyClosed);
            $this->assertFalse($d->canClose());
            $this->assertSame([], $d->blockers);
            $d->assertCanClose();
        }
    }
}
