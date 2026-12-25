<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Purchasing;

use App\Domain\Purchasing\Enums\PurchaseOrderStatus as S;
use App\Domain\Purchasing\Workflows\PurchaseOrderWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class PurchaseOrderWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new PurchaseOrderWorkflow(), S::class, [
            [S::Draft, S::Sent],
            [S::Draft, S::Cancelled],
            [S::Sent, S::Cancelled],
            [S::Sent, S::PartiallyReceived],
            [S::Sent, S::Received],
            [S::PartiallyReceived, S::Received],
            [S::Received, S::Closed],
            [S::PartiallyReceived, S::Closed],
        ]);
    }

    public function test_sending_needs_a_chosen_supplier_and_lines(): void
    {
        $this->assertEachFactIsRequired(
            new PurchaseOrderWorkflow(),
            S::Draft,
            S::Sent,
            [Permission::PO_MANAGE],
            [PurchaseOrderWorkflow::FACT_SUPPLIER_SELECTED, PurchaseOrderWorkflow::FACT_HAS_LINES],
        );
    }

    public function test_receiving_is_driven_by_the_receipt_permission(): void
    {
        $w = new PurchaseOrderWorkflow();

        $this->assertEachFactIsRequired($w, S::Sent, S::PartiallyReceived, [Permission::RECEIPT_RECORD], [PurchaseOrderWorkflow::FACT_SOME_RECEIVED]);
        $this->assertEachFactIsRequired($w, S::Sent, S::Received, [Permission::RECEIPT_RECORD], [PurchaseOrderWorkflow::FACT_ALL_LINES_RECEIVED]);
        $this->assertEachFactIsRequired($w, S::PartiallyReceived, S::Received, [Permission::RECEIPT_RECORD], [PurchaseOrderWorkflow::FACT_ALL_LINES_RECEIVED]);
        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Sent, S::Received, $this->ctx([Permission::PO_MANAGE], null, ['all_lines_received' => true])));
    }

    public function test_cancelling_a_sent_order_and_closing_short_need_a_reason(): void
    {
        $w = new PurchaseOrderWorkflow();
        $manage = [Permission::PO_MANAGE];

        $this->assertNull($w->apply(S::Draft, S::Cancelled, $this->ctx($manage))->reason);
        $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply(S::Sent, S::Cancelled, $this->ctx($manage)));
        $this->assertDomainError(ReasonRequired::CODE, fn () => $w->apply(S::PartiallyReceived, S::Closed, $this->ctx($manage)));
        $this->assertSame(S::Closed, $w->apply(S::PartiallyReceived, S::Closed, $this->ctx($manage, 'supplier cannot deliver the rest'))->to);
        $this->assertSame(S::Closed, $w->apply(S::Received, S::Closed, $this->ctx($manage))->to);
    }

    public function test_closed_and_cancelled_are_final(): void
    {
        $w = new PurchaseOrderWorkflow();

        foreach ([S::Closed, S::Cancelled] as $s) {
            $this->assertTrue($s->isTerminal());
            $this->assertSame([], $w->allowedTargets($s));
        }
    }
}
