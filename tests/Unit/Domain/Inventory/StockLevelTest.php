<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\Exceptions\InvalidStockLevel;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class StockLevelTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v): Quantity
    {
        return Quantity::of($v, new Unit('m'));
    }

    private function level(string $physical, string $reserved = '0'): StockLevel
    {
        return new StockLevel($this->q($physical), $this->q($reserved));
    }

    public function test_physical_reserved_and_available_are_three_numbers(): void
    {
        $level = $this->level('50')->reserve($this->q('12'));

        $this->assertSame('50.0000', $level->physical->value());
        $this->assertSame('12.0000', $level->reserved->value());
        $this->assertSame('38.0000', $level->available()->value());
    }

    public function test_cannot_reserve_more_than_available(): void
    {
        $level = $this->level('50', '12');

        $this->assertDomainError(InsufficientStock::CODE, fn () => $level->reserve($this->q('38.0001')));
        $this->assertSame('50.0000', $level->reserve($this->q('38'))->reserved->value());
    }

    public function test_invalid_levels_are_rejected(): void
    {
        $this->assertDomainError(InvalidStockLevel::CODE, fn () => $this->level('10', '10.0001'));
        $this->assertDomainError(InvalidStockLevel::CODE, fn () => $this->level('-1'));
        $this->assertDomainError(InvalidStockLevel::CODE, fn () => new StockLevel($this->q('10'), $this->q('-1')));
    }

    public function test_consuming_reserved_stock_lowers_physical_and_reserved(): void
    {
        $level = $this->level('50', '12')->consumeReserved($this->q('10'));

        $this->assertSame('40.0000', $level->physical->value());
        $this->assertSame('2.0000', $level->reserved->value());
        $this->assertSame('38.0000', $level->available()->value());
    }

    public function test_cannot_consume_more_than_reserved_under_a_reservation(): void
    {
        $this->assertDomainError(InvalidStockMovement::CODE, fn () => $this->level('50', '12')->consumeReserved($this->q('12.0001')));
    }

    public function test_consuming_unreserved_stock_lowers_physical_only_and_needs_free_stock(): void
    {
        $level = $this->level('50', '12')->consumeUnreserved($this->q('5'));

        $this->assertSame('45.0000', $level->physical->value());
        $this->assertSame('12.0000', $level->reserved->value());
        $this->assertDomainError(InsufficientStock::CODE, fn () => $level->consumeUnreserved($this->q('33.0001')));
    }

    public function test_releasing_a_reservation_keeps_physical_stock(): void
    {
        $level = $this->level('40', '2')->releaseReservation($this->q('2'));

        $this->assertSame('40.0000', $level->physical->value());
        $this->assertSame('0.0000', $level->reserved->value());
        $this->assertSame('40.0000', $level->available()->value());
    }

    public function test_cannot_release_more_than_reserved(): void
    {
        $this->assertDomainError(InvalidStockMovement::CODE, fn () => $this->level('40', '2')->releaseReservation($this->q('3')));
    }

    public function test_receiving_increases_physical(): void
    {
        $this->assertSame('15.0000', $this->level('10')->receive($this->q('5'))->physical->value());
    }

    public function test_movements_need_a_positive_quantity(): void
    {
        $level = $this->level('10', '5');

        foreach (['0', '-1'] as $bad) {
            $this->assertDomainError(InvalidStockMovement::CODE, fn () => $level->receive($this->q($bad)));
            $this->assertDomainError(InvalidStockMovement::CODE, fn () => $level->reserve($this->q($bad)));
            $this->assertDomainError(InvalidStockMovement::CODE, fn () => $level->consumeReserved($this->q($bad)));
        }
    }

    public function test_operations_do_not_mutate_the_original(): void
    {
        $level = $this->level('10');
        $level->reserve($this->q('4'));

        $this->assertSame('0.0000', $level->reserved->value());
    }
}
