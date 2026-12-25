<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Delivery;

use App\Domain\Delivery\Enums\DeliveryBlocker;
use App\Domain\Delivery\Rules\DeliveryReadiness;
use App\Domain\Delivery\Rules\OfDeliveryState;
use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Sales\Enums\SalesOrderStatus;
use PHPUnit\Framework\TestCase;

final class DeliveryReadinessTest extends TestCase
{
    private function of(string $n, OfStatus $s = OfStatus::Closed, bool $packaging = true, bool $nc = false): OfDeliveryState
    {
        return new OfDeliveryState($n, $s, $packaging, $nc);
    }

    public function test_ready_when_every_of_is_closed_with_packaging_passed(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [$this->of('OF-1'), $this->of('OF-2')]);

        $this->assertTrue($r->isReady());
        $this->assertSame([], $r->issues);
    }

    public function test_one_unfinished_of_blocks_the_whole_order(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [
            $this->of('OF-1'),
            $this->of('OF-2', OfStatus::InProgress, false),
        ]);

        $this->assertFalse($r->isReady());
        $this->assertTrue($r->has(DeliveryBlocker::OfNotClosed));
        $this->assertSame('OF-2', $r->issues[0]->ofNumber);
        $this->assertCount(1, $r->issues);
    }

    public function test_a_completed_but_not_closed_of_is_not_enough(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [$this->of('OF-1', OfStatus::Completed)]);

        $this->assertTrue($r->has(DeliveryBlocker::OfNotClosed));
    }

    public function test_failed_packaging_check_blocks_a_closed_of(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [$this->of('OF-1', OfStatus::Closed, false)]);

        $this->assertTrue($r->has(DeliveryBlocker::PackagingCheckMissing));
        $this->assertFalse($r->has(DeliveryBlocker::OfNotClosed));
    }

    public function test_open_non_conformity_blocks(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [$this->of('OF-1', OfStatus::Closed, true, true)]);

        $this->assertTrue($r->has(DeliveryBlocker::OpenNonConformity));
    }

    public function test_cancelled_ofs_are_ignored(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [
            $this->of('OF-1'),
            $this->of('OF-2', OfStatus::Cancelled, false),
        ]);

        $this->assertTrue($r->isReady());
    }

    public function test_an_order_without_live_ofs_is_not_ready(): void
    {
        $this->assertTrue(DeliveryReadiness::evaluate(SalesOrderStatus::Confirmed, [])->has(DeliveryBlocker::NoManufacturingOrders));
        $this->assertTrue(DeliveryReadiness::evaluate(SalesOrderStatus::Confirmed, [$this->of('OF-1', OfStatus::Cancelled)])->has(DeliveryBlocker::NoManufacturingOrders));
    }

    public function test_cancelled_or_delivered_orders_are_not_deliverable(): void
    {
        foreach ([SalesOrderStatus::Cancelled, SalesOrderStatus::Delivered] as $status) {
            $r = DeliveryReadiness::evaluate($status, [$this->of('OF-1')]);

            $this->assertFalse($r->isReady());
            $this->assertTrue($r->has(DeliveryBlocker::OrderNotDeliverable));
        }
    }

    public function test_all_problems_are_reported_together(): void
    {
        $r = DeliveryReadiness::evaluate(SalesOrderStatus::InProduction, [
            $this->of('OF-1', OfStatus::Blocked, false, true),
            $this->of('OF-2', OfStatus::Closed, false),
        ]);

        $this->assertCount(3, $r->issues);
    }
}
