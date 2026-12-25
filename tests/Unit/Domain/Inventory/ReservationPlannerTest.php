<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Inventory;

use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\Rules\ReservationPlanner;
use App\Domain\Inventory\Rules\ReservationRequest;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Exceptions\UnitMismatch;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class ReservationPlannerTest extends TestCase
{
    use WorkflowTestHelpers;

    private function q(string $v, string $unit = 'm'): Quantity
    {
        return Quantity::of($v, new Unit($unit));
    }

    private function level(string $physical, string $reserved = '0'): StockLevel
    {
        return new StockLevel($this->q($physical), $this->q($reserved));
    }

    private function req(int $product, string $qty): ReservationRequest
    {
        return new ReservationRequest($product, $this->q($qty));
    }

    public function test_approves_when_every_component_is_available(): void
    {
        $decision = (new ReservationPlanner())->decide(
            [$this->req(1, '12'), $this->req(2, '4')],
            [1 => $this->level('20'), 2 => $this->level('4')],
        );

        $this->assertTrue($decision->approved);
        $this->assertSame([1, 2], array_map(fn ($r) => $r->productId, $decision->reservations));
        $this->assertSame([], $decision->shortages);
    }

    public function test_all_or_nothing_one_short_component_reserves_nothing(): void
    {
        $levels = [1 => $this->level('20'), 2 => $this->level('3'), 3 => $this->level('9')];

        $decision = (new ReservationPlanner())->decide([$this->req(1, '12'), $this->req(2, '4'), $this->req(3, '9')], $levels);

        $this->assertFalse($decision->approved);
        $this->assertSame([], $decision->reservations);
        $this->assertCount(1, $decision->shortages);
        $this->assertSame(2, $decision->shortages[0]->productId);
        $this->assertSame('1.0000', $decision->shortages[0]->missing()->value());
        $this->assertSame('0.0000', $levels[1]->reserved->value());
    }

    public function test_all_shortages_are_reported_together(): void
    {
        $decision = (new ReservationPlanner())->decide([$this->req(1, '5'), $this->req(2, '5')], [1 => $this->level('1'), 2 => $this->level('2')]);

        $this->assertSame([1, 2], array_map(fn ($s) => $s->productId, $decision->shortages));
    }

    public function test_reserved_stock_is_not_available(): void
    {
        $decision = (new ReservationPlanner())->decide([$this->req(1, '9')], [1 => $this->level('20', '12')]);

        $this->assertFalse($decision->approved);
        $this->assertSame('8.0000', $decision->shortages[0]->available->value());
    }

    public function test_requests_for_the_same_product_are_added_together(): void
    {
        $decision = (new ReservationPlanner())->decide([$this->req(1, '8'), $this->req(1, '8')], [1 => $this->level('12')]);

        $this->assertFalse($decision->approved);
        $this->assertSame('16.0000', $decision->shortages[0]->required->value());

        $merged = (new ReservationPlanner())->decide([$this->req(1, '5'), $this->req(1, '4')], [1 => $this->level('12')]);
        $this->assertCount(1, $merged->reservations);
        $this->assertSame('9.0000', $merged->reservations[0]->quantity->value());
    }

    public function test_a_product_without_a_stock_record_is_a_shortage(): void
    {
        $decision = (new ReservationPlanner())->decide([$this->req(7, '1')], []);

        $this->assertFalse($decision->approved);
        $this->assertSame('0.0000', $decision->shortages[0]->available->value());
    }

    public function test_applying_a_decision_returns_new_levels_and_keeps_the_input(): void
    {
        $levels = [1 => $this->level('20')];
        $decision = (new ReservationPlanner())->decide([$this->req(1, '12')], $levels);

        $after = $decision->applyTo($levels);

        $this->assertSame('12.0000', $after[1]->reserved->value());
        $this->assertSame('8.0000', $after[1]->available()->value());
        $this->assertSame('0.0000', $levels[1]->reserved->value());
    }

    public function test_a_refused_decision_cannot_be_applied(): void
    {
        $levels = [1 => $this->level('5')];
        $decision = (new ReservationPlanner())->decide([$this->req(1, '12')], $levels);

        $this->assertDomainError(InsufficientStock::CODE, fn () => $decision->applyTo($levels));
        $this->assertDomainError(InsufficientStock::CODE, fn () => $decision->assertApproved());
    }

    public function test_two_ofs_cannot_reserve_the_same_stock(): void
    {
        $planner = new ReservationPlanner();
        $levels = [1 => $this->level('12')];

        $first = $planner->decide([$this->req(1, '8')], $levels);
        $this->assertTrue($first->approved);
        $levels = $first->applyTo($levels);

        $second = $planner->decide([$this->req(1, '8')], $levels);
        $this->assertFalse($second->approved);
        $this->assertSame('4.0000', $second->shortages[0]->available->value());
        $this->assertSame('12.0000', $levels[1]->physical->value());
        $this->assertSame('8.0000', $levels[1]->reserved->value());
    }

    public function test_reservations_never_exceed_physical_stock(): void
    {
        $planner = new ReservationPlanner();
        $levels = [1 => $this->level('12')];
        $granted = 0;

        for ($i = 0; $i < 3; $i++) {
            $decision = $planner->decide([$this->req(1, '5')], $levels);

            if ($decision->approved) {
                $levels = $decision->applyTo($levels);
                $granted++;
            }
        }

        $this->assertSame(2, $granted);
        $this->assertSame('10.0000', $levels[1]->reserved->value());
        $this->assertFalse($levels[1]->reserved->isGreaterThan($levels[1]->physical));
    }

    public function test_requests_need_a_positive_quantity_and_matching_units(): void
    {
        $planner = new ReservationPlanner();

        $this->assertDomainError(InvalidStockMovement::CODE, fn () => $planner->decide([$this->req(1, '0')], []));
        $this->assertDomainError(UnitMismatch::CODE, fn () => $planner->decide([new ReservationRequest(1, $this->q('1', 'kg'))], [1 => $this->level('10')]));
    }
}
