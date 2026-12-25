<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Sales\Exceptions\OrderHasActiveOfs;
use App\Domain\Sales\Exceptions\OrderHasProductionHistory;
use App\Domain\Sales\Rules\OrderDeletionPolicy;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OrderDeletionPolicyTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_an_order_with_an_active_of_cannot_be_deleted(): void
    {
        $policy = new OrderDeletionPolicy();

        foreach ([O::Draft, O::Confirmed, O::Planned, O::InProgress, O::Blocked, O::Completed] as $status) {
            $this->assertDomainError(OrderHasActiveOfs::CODE, fn () => $policy->assertDeletable([O::Cancelled, $status]));
            $this->assertFalse($policy->canDelete([$status]));
        }
    }

    public function test_the_active_rule_wins_over_the_history_rule(): void
    {
        $this->assertDomainError(OrderHasActiveOfs::CODE, fn () => (new OrderDeletionPolicy())->assertDeletable([O::Closed, O::InProgress]));
    }

    public function test_closed_ofs_keep_the_order_from_being_deleted(): void
    {
        $policy = new OrderDeletionPolicy();

        $this->assertDomainError(OrderHasProductionHistory::CODE, fn () => $policy->assertDeletable([O::Closed]));
        $this->assertFalse($policy->canDelete([O::Closed, O::Cancelled]));
    }

    public function test_an_order_without_live_ofs_can_be_deleted(): void
    {
        $policy = new OrderDeletionPolicy();

        $this->assertTrue($policy->canDelete([]));
        $this->assertTrue($policy->canDelete([O::Cancelled, O::Cancelled]));
    }
}
