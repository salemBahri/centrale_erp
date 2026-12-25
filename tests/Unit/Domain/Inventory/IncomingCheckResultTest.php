<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Exceptions\InvalidReceiptLine;
use App\Domain\Inventory\Rules\IncomingCheckResult;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class IncomingCheckResultTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    public function test_a_pending_check_lets_nothing_enter_stock(): void
    {
        $r = IncomingCheckResult::pending($this->q('10'));

        $this->assertFalse($r->decided);
        $this->assertTrue($r->enterableStock()->isZero());
    }

    public function test_only_the_accepted_quantity_of_a_decided_check_enters_stock(): void
    {
        $this->assertSame('10.0000', IncomingCheckResult::decided($this->q('10'), $this->q('10'), $this->q('0'))->enterableStock()->value());
        $this->assertSame('8.0000', IncomingCheckResult::decided($this->q('10'), $this->q('8'), $this->q('2'))->enterableStock()->value());
        $this->assertTrue(IncomingCheckResult::decided($this->q('10'), $this->q('0'), $this->q('10'))->enterableStock()->isZero());
    }

    public function test_accepted_plus_rejected_must_equal_received(): void
    {
        $this->assertDomainError(InvalidReceiptLine::CODE, fn () => IncomingCheckResult::decided($this->q('10'), $this->q('8'), $this->q('1')));
        $this->assertDomainError(InvalidReceiptLine::CODE, fn () => IncomingCheckResult::decided($this->q('10'), $this->q('11'), $this->q('-1')));
    }

    public function test_received_quantity_must_be_positive(): void
    {
        $this->assertDomainError(InvalidReceiptLine::CODE, fn () => IncomingCheckResult::pending($this->q('0')));
        $this->assertDomainError(InvalidReceiptLine::CODE, fn () => IncomingCheckResult::decided($this->q('0'), $this->q('0'), $this->q('0')));
    }
}
