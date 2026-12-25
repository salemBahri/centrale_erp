<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Inventory\Enums\ReservationStatus;
use App\Domain\Inventory\Exceptions\InvalidReservation;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\StockLevel;
use App\Domain\Manufacturing\Enums\OfStatus as O;
use App\Domain\Manufacturing\Exceptions\OfClosureBlocked;
use App\Domain\Manufacturing\Rules\OfClosure;
use App\Domain\Manufacturing\Rules\OfClosureInput;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\UnitMismatch;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OfClosureTest extends TestCase
{
    use WorkflowTestHelpers;

    private function m(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    private function pcs(string $v): Quantity
    {
        return Quantity::of($v, new Unit('pcs'));
    }

    private function input(O $status = O::Completed, bool $packaging = true, bool $nc = false): OfClosureInput
    {
        return new OfClosureInput(
            10,
            500,
            $this->pcs('2'),
            $status,
            $packaging,
            $nc,
            [1 => $this->m('12')],
            [1 => $this->m('10')],
            120,
            130,
        );
    }

    /** raw level after consuming 10 of the 12 reserved for OF 10; 2 still reserved */
    private function afterConsumption(): array
    {
        $reservation = Reservation::create(10, 1, $this->m('12'))->consume($this->m('10'));
        $levels = [1 => new StockLevel($this->m('40'), $this->m('2'))];

        return [$reservation, $levels];
    }

    private function fgLevel(string $physical = '0'): StockLevel
    {
        return new StockLevel($this->pcs($physical), $this->pcs('0'));
    }

    public function test_closing_releases_the_unused_reservation_and_receives_finished_goods_once(): void
    {
        [$reservation, $levels] = $this->afterConsumption();

        $plan = (new OfClosure())->plan($this->input(), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE]));

        $this->assertFalse($plan->alreadyClosed);
        $this->assertSame(O::Closed, $plan->history->to);
        $this->assertSame(O::Completed, $plan->history->from);

        $this->assertCount(1, $plan->releases);
        $this->assertSame('2.0000', $plan->releases[0]->released->value());
        $this->assertTrue($plan->releases[0]->scrapQuantity()->isZero());
        $this->assertSame(ReservationStatus::Released, $plan->releases[0]->reservation->status());
        $this->assertSame('40.0000', $plan->rawLevels[1]->physical->value());
        $this->assertSame('0.0000', $plan->rawLevels[1]->reserved->value());

        $this->assertSame([10, 500, '2.0000'], [$plan->finishedGoodsReceipt->ofId, $plan->finishedGoodsReceipt->productId, $plan->finishedGoodsReceipt->quantity->value()]);
        $this->assertSame('2.0000', $plan->finishedGoodsLevel->physical->value());
    }

    public function test_the_variance_report_comes_with_the_plan(): void
    {
        [$reservation, $levels] = $this->afterConsumption();

        $plan = (new OfClosure())->plan($this->input(), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE]));

        $this->assertSame('-2.0000', $plan->variance->materials[0]->variance->value());
        $this->assertSame(10, $plan->variance->timeVarianceMinutes());
    }

    public function test_the_variance_report_is_available_before_the_of_is_closable(): void
    {
        $report = (new OfClosure())->varianceReport($this->input(O::InProgress));

        $this->assertSame(10, $report->timeVarianceMinutes());
        $this->assertCount(1, $report->materials);
    }

    public function test_closing_twice_adds_no_second_receipt_and_releases_nothing(): void
    {
        [$reservation, $levels] = $this->afterConsumption();
        $closure = new OfClosure();
        $ctx = $this->ctx([Permission::OF_CLOSE]);

        $first = $closure->plan($this->input(), [$reservation], $levels, $this->fgLevel(), $ctx);
        $second = $closure->plan($this->input(O::Closed), [$first->releases[0]->reservation], $first->rawLevels, $first->finishedGoodsLevel, $ctx);

        $this->assertTrue($second->alreadyClosed);
        $this->assertNull($second->history);
        $this->assertNull($second->finishedGoodsReceipt);
        $this->assertSame([], $second->releases);
        $this->assertSame('2.0000', $second->finishedGoodsLevel->physical->value());
        $this->assertSame('40.0000', $second->rawLevels[1]->physical->value());
    }

    public function test_finished_goods_do_not_enter_stock_before_closure(): void
    {
        [$reservation, $levels] = $this->afterConsumption();
        $fg = $this->fgLevel('5');

        foreach ([O::InProgress, O::Blocked, O::Completed] as $status) {
            try {
                (new OfClosure())->plan($this->input($status, false, true), [$reservation], $levels, $fg, $this->ctx([Permission::OF_CLOSE]));
                $this->fail('Expected the closure to be refused.');
            } catch (OfClosureBlocked) {
                $this->assertSame('5.0000', $fg->physical->value());
            }
        }
    }

    public function test_an_open_non_conformity_blocks_the_whole_closure(): void
    {
        [$reservation, $levels] = $this->afterConsumption();

        $this->assertDomainError(OfClosureBlocked::CODE, fn () => (new OfClosure())->plan($this->input(O::Completed, true, true), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE])));
    }

    public function test_a_failed_packaging_check_blocks_the_whole_closure(): void
    {
        [$reservation, $levels] = $this->afterConsumption();

        $this->assertDomainError(OfClosureBlocked::CODE, fn () => (new OfClosure())->plan($this->input(O::Completed, false), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE])));
    }

    public function test_closing_needs_the_closing_permission(): void
    {
        [$reservation, $levels] = $this->afterConsumption();
        $closure = new OfClosure();

        $this->assertDomainError(PermissionDenied::CODE, fn () => $closure->plan($this->input(), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_PLAN])));
        $this->assertDomainError(PermissionDenied::CODE, fn () => $closure->plan($this->input(O::Closed), [], [], $this->fgLevel(), $this->ctx([])));
    }

    public function test_a_reservation_of_another_of_is_refused(): void
    {
        $foreign = Reservation::create(99, 1, $this->m('12'));
        $levels = [1 => new StockLevel($this->m('40'), $this->m('12'))];

        $this->assertDomainError(InvalidReservation::CODE, fn () => (new OfClosure())->plan($this->input(), [$foreign], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE])));
    }

    public function test_a_fully_consumed_reservation_releases_nothing(): void
    {
        $reservation = Reservation::create(10, 1, $this->m('12'))->consume($this->m('12'));
        $levels = [1 => new StockLevel($this->m('38'), $this->m('0'))];

        $plan = (new OfClosure())->plan($this->input(), [$reservation], $levels, $this->fgLevel(), $this->ctx([Permission::OF_CLOSE]));

        $this->assertTrue($plan->releases[0]->released->isZero());
        $this->assertSame('38.0000', $plan->rawLevels[1]->physical->value());
    }

    public function test_finished_goods_must_use_the_product_unit(): void
    {
        [$reservation, $levels] = $this->afterConsumption();

        $this->assertDomainError(UnitMismatch::CODE, fn () => (new OfClosure())->plan($this->input(), [$reservation], $levels, new StockLevel($this->m('0'), $this->m('0')), $this->ctx([Permission::OF_CLOSE])));
    }

    public function test_the_inputs_are_not_modified(): void
    {
        [$reservation, $levels] = $this->afterConsumption();
        $fg = $this->fgLevel('3');

        (new OfClosure())->plan($this->input(), [$reservation], $levels, $fg, $this->ctx([Permission::OF_CLOSE]));

        $this->assertSame('2.0000', $levels[1]->reserved->value());
        $this->assertSame('3.0000', $fg->physical->value());
        $this->assertSame('2.0000', $reservation->remaining()->value());
    }
}
