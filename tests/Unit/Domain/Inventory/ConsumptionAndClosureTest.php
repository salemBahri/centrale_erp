<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Enums\ReservationStatus as S;
use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\Rules\ConsumptionRules;
use App\Domain\Inventory\Rules\ReservationClosure;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ConsumptionAndClosureTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    /** @return array{StockLevel, Reservation} physical 50, 12 reserved for the OF */
    private function reserved(): array
    {
        return [
            (new StockLevel($this->q('50'), $this->q('0')))->reserve($this->q('12')),
            Reservation::create(100, 5, $this->q('12')),
        ];
    }

    public function test_reserve_12_consume_10_release_2(): void
    {
        [$level, $reservation] = $this->reserved();

        $consumed = (new ConsumptionRules())->consume($level, $reservation, $this->q('10'));

        $this->assertSame('40.0000', $consumed->level->physical->value());
        $this->assertSame('2.0000', $consumed->level->reserved->value());
        $this->assertSame('2.0000', $consumed->reservation->remaining()->value());
        $this->assertSame('10.0000', $consumed->fromReservation->value());
        $this->assertTrue($consumed->beyondReservation->isZero());

        $closed = (new ReservationClosure())->release($consumed->level, $consumed->reservation);

        $this->assertSame('2.0000', $closed->released->value());
        $this->assertSame('40.0000', $closed->level->physical->value());
        $this->assertSame('0.0000', $closed->level->reserved->value());
        $this->assertSame('40.0000', $closed->level->available()->value());
        $this->assertSame(S::Released, $closed->reservation->status());
        $this->assertSame('10.0000', $closed->reservation->consumed->value());
    }

    public function test_released_quantity_is_never_scrap(): void
    {
        [$level, $reservation] = $this->reserved();
        $consumed = (new ConsumptionRules())->consume($level, $reservation, $this->q('10'));

        $closed = (new ReservationClosure())->release($consumed->level, $consumed->reservation);

        $this->assertTrue($closed->released->isPositive());
        $this->assertTrue($closed->scrapQuantity()->isZero());
        $this->assertSame('40.0000', $closed->level->physical->value());
    }

    public function test_closing_twice_releases_nothing_the_second_time(): void
    {
        [$level, $reservation] = $this->reserved();
        $consumed = (new ConsumptionRules())->consume($level, $reservation, $this->q('10'));
        $closure = new ReservationClosure();

        $first = $closure->release($consumed->level, $consumed->reservation);
        $second = $closure->release($first->level, $first->reservation);

        $this->assertTrue($second->released->isZero());
        $this->assertSame('40.0000', $second->level->physical->value());
        $this->assertSame('0.0000', $second->level->reserved->value());
        $this->assertSame('2.0000', $second->reservation->released->value());
    }

    public function test_cancelling_before_any_consumption_releases_the_whole_reservation(): void
    {
        [$level, $reservation] = $this->reserved();

        $closed = (new ReservationClosure())->release($level, $reservation);

        $this->assertSame('12.0000', $closed->released->value());
        $this->assertSame('50.0000', $closed->level->physical->value());
        $this->assertSame('50.0000', $closed->level->available()->value());
    }

    public function test_a_fully_consumed_reservation_releases_nothing_at_closure(): void
    {
        [$level, $reservation] = $this->reserved();
        $consumed = (new ConsumptionRules())->consume($level, $reservation, $this->q('12'));

        $closed = (new ReservationClosure())->release($consumed->level, $consumed->reservation);

        $this->assertTrue($closed->released->isZero());
        $this->assertSame(S::Consumed, $closed->reservation->status());
    }

    public function test_consuming_beyond_the_reservation_takes_the_rest_from_free_stock(): void
    {
        [$level, $reservation] = $this->reserved();

        $result = (new ConsumptionRules())->consume($level, $reservation, $this->q('14'));

        $this->assertSame('12.0000', $result->fromReservation->value());
        $this->assertSame('2.0000', $result->beyondReservation->value());
        $this->assertSame('36.0000', $result->level->physical->value());
        $this->assertSame('0.0000', $result->level->reserved->value());
        $this->assertSame(S::Consumed, $result->reservation->status());
    }

    public function test_overconsumption_is_refused_when_free_stock_cannot_cover_it(): void
    {
        $level = (new StockLevel($this->q('13'), $this->q('0')))->reserve($this->q('12'));
        $reservation = Reservation::create(100, 5, $this->q('12'));

        $this->assertDomainError(InsufficientStock::CODE, fn () => (new ConsumptionRules())->consume($level, $reservation, $this->q('14')));
    }

    public function test_consumption_needs_a_positive_quantity(): void
    {
        [$level, $reservation] = $this->reserved();

        $this->assertDomainError(InvalidStockMovement::CODE, fn () => (new ConsumptionRules())->consume($level, $reservation, $this->q('0')));
    }

    public function test_the_inputs_are_not_modified(): void
    {
        [$level, $reservation] = $this->reserved();
        (new ConsumptionRules())->consume($level, $reservation, $this->q('10'));

        $this->assertSame('50.0000', $level->physical->value());
        $this->assertSame('12.0000', $reservation->remaining()->value());
    }
}
