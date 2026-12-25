<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Sales;

use App\Domain\Sales\Enums\QuoteStatus as S;
use App\Domain\Sales\Workflows\QuoteWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class QuoteWorkflowTest extends TestCase
{
    use WorkflowTestHelpers;

    public function test_transition_matrix(): void
    {
        $this->assertTransitionMatrix(new QuoteWorkflow(), S::class, [
            [S::Draft, S::Sent],
            [S::Sent, S::Accepted],
            [S::Sent, S::Rejected],
            [S::Sent, S::Expired],
        ]);
    }

    public function test_sending_needs_lines_and_manual_prices(): void
    {
        $this->assertEachFactIsRequired(
            new QuoteWorkflow(),
            S::Draft,
            S::Sent,
            [Permission::QUOTE_MANAGE],
            [QuoteWorkflow::FACT_HAS_LINES, QuoteWorkflow::FACT_ALL_LINES_PRICED],
        );
    }

    public function test_acceptance_needs_its_own_permission(): void
    {
        $w = new QuoteWorkflow();

        $this->assertDomainError(PermissionDenied::CODE, fn () => $w->apply(S::Sent, S::Accepted, $this->ctx([Permission::QUOTE_MANAGE])));
        $this->assertSame(S::Accepted, $w->apply(S::Sent, S::Accepted, $this->ctx([Permission::QUOTE_ACCEPT]))->to);
    }

    public function test_expiry_is_system_driven(): void
    {
        $this->assertSame(S::Expired, (new QuoteWorkflow())->apply(S::Sent, S::Expired, $this->ctx())->to);
    }

    public function test_terminal_states_have_no_exit(): void
    {
        $w = new QuoteWorkflow();

        foreach ([S::Accepted, S::Rejected, S::Expired] as $s) {
            $this->assertTrue($s->isTerminal());
            $this->assertSame([], $w->allowedTargets($s));
        }

        $this->assertFalse(S::Draft->isTerminal());
    }
}
