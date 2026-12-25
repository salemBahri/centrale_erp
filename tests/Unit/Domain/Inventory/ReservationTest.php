<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Enums\ReservationStatus as S;
use App\Domain\Inventory\Exceptions\InvalidReservation;
use App\Domain\Inventory\Exceptions\ReservationExceeded;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\Workflows\ReservationWorkflow;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ReservationTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    private function reservation(string $reserved = '12'): Reservation
    {
        return Reservation::create(100, 5, $this->q($reserved));
    }

    public function test_a_new_reservation_is_active_with_everything_remaining(): void
    {
        $r = $this->reservation();

        $this->assertSame(S::Active, $r->status());
        $this->assertSame('12.0000', $r->remaining()->value());
    }

    public function test_reserve_12_consume_10_keeps_2_reserved(): void
    {
        $r = $this->reservation()->consume($this->q('10'));

        $this->assertSame('10.0000', $r->consumed->value());
        $this->assertSame('2.0000', $r->remaining()->value());
        $this->assertSame(S::PartiallyConsumed, $r->status());
    }

    public function test_releasing_the_remaining_2_is_a_release_not_a_consumption(): void
    {
        $r = $this->reservation()->consume($this->q('10'))->releaseRemaining();

        $this->assertSame('2.0000', $r->released->value());
        $this->assertSame('10.0000', $r->consumed->value());
        $this->assertSame('0.0000', $r->remaining()->value());
        $this->assertSame(S::Released, $r->status());
    }

    public function test_fully_consumed_reservation(): void
    {
        $r = $this->reservation()->consume($this->q('12'));

        $this->assertSame(S::Consumed, $r->status());
        $this->assertSame('0.0000', $r->releaseRemaining()->released->value());
        $this->assertSame(S::Consumed, $r->releaseRemaining()->status());
    }

    public function test_releasing_without_consumption_releases_everything(): void
    {
        $r = $this->reservation()->releaseRemaining();

        $this->assertSame('12.0000', $r->released->value());
        $this->assertSame(S::Released, $r->status());
    }

    public function test_releasing_twice_changes_nothing(): void
    {
        $once = $this->reservation()->consume($this->q('10'))->releaseRemaining();
        $twice = $once->releaseRemaining();

        $this->assertSame($once->released->value(), $twice->released->value());
    }

    public function test_cannot_consume_more_than_remains(): void
    {
        $r = $this->reservation()->consume($this->q('10'));

        $this->assertDomainError(ReservationExceeded::CODE, fn () => $r->consume($this->q('2.0001')));
        $this->assertDomainError(InvalidReservation::CODE, fn () => $r->consume($this->q('0')));
    }

    public function test_invalid_reservations_are_rejected(): void
    {
        $this->assertDomainError(InvalidReservation::CODE, fn () => Reservation::create(1, 1, $this->q('0')));
        $this->assertDomainError(InvalidReservation::CODE, fn () => new Reservation(1, 1, $this->q('10'), $this->q('8'), $this->q('3')));
        $this->assertDomainError(InvalidReservation::CODE, fn () => new Reservation(1, 1, $this->q('10'), $this->q('-1'), $this->q('0')));
    }

    public function test_every_status_change_is_a_transition_the_workflow_allows(): void
    {
        $workflow = new ReservationWorkflow();
        $active = $this->reservation();
        $partial = $active->consume($this->q('10'));
        $consumed = $active->consume($this->q('12'));

        $this->assertTrue($workflow->canTransition($active->status(), $partial->status()));
        $this->assertTrue($workflow->canTransition($active->status(), $consumed->status()));
        $this->assertTrue($workflow->canTransition($partial->status(), $partial->releaseRemaining()->status()));
        $this->assertTrue($workflow->canTransition($active->status(), $active->releaseRemaining()->status()));
        $this->assertTrue($workflow->canTransition($partial->status(), $partial->consume($this->q('2'))->status()));
    }
}
