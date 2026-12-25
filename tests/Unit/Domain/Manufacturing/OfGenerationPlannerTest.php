<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Manufacturing;

use App\Domain\Manufacturing\Exceptions\InvalidOrderLine;
use App\Domain\Manufacturing\Exceptions\OfEligibilityUndecided;
use App\Domain\Manufacturing\Rules\OfGenerationPlanner;
use App\Domain\Manufacturing\Rules\OrderLineInput;
use App\Domain\Sales\Enums\OrderLineKind as K;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Domain\Support\WorkflowTestHelpers;

final class OfGenerationPlannerTest extends TestCase
{
    use WorkflowTestHelpers;

    private function line(int $id, K $kind = K::Manufactured, string $qty = '1', ?int $product = null): OrderLineInput
    {
        return new OrderLineInput($id, $kind, $product ?? $id * 100, Quantity::of($qty, new Unit('pcs')));
    }

    public function test_one_of_per_manufactured_line_with_its_own_product_and_quantity(): void
    {
        $plan = (new OfGenerationPlanner())->plan([$this->line(1, K::Manufactured, '2', 501), $this->line(2, K::Manufactured, '1', 502)], []);

        $this->assertCount(2, $plan->toCreate);
        $this->assertSame([1, 501, '2.0000'], [$plan->toCreate[0]->lineId, $plan->toCreate[0]->productId, $plan->toCreate[0]->quantity->value()]);
        $this->assertSame([2, 502, '1.0000'], [$plan->toCreate[1]->lineId, $plan->toCreate[1]->productId, $plan->toCreate[1]->quantity->value()]);
        $this->assertFalse($plan->isNoop());
    }

    public function test_customer_fabric_line_creates_no_of(): void
    {
        $plan = (new OfGenerationPlanner())->plan([$this->line(1), $this->line(2, K::CustomerFabric, '6'), $this->line(3)], []);

        $this->assertSame([1, 3], array_map(fn ($d) => $d->lineId, $plan->toCreate));
        $this->assertSame([2], $plan->skippedCustomerFabric);
    }

    public function test_confirming_twice_creates_nothing_new(): void
    {
        $lines = [$this->line(1), $this->line(2, K::CustomerFabric), $this->line(3)];
        $planner = new OfGenerationPlanner();

        $first = $planner->plan($lines, []);
        $second = $planner->plan($lines, array_map(fn ($d) => $d->lineId, $first->toCreate));

        $this->assertCount(2, $first->toCreate);
        $this->assertSame([], $second->toCreate);
        $this->assertSame([1, 3], $second->alreadyGenerated);
        $this->assertTrue($second->isNoop());
    }

    public function test_only_missing_lines_get_an_of(): void
    {
        $plan = (new OfGenerationPlanner())->plan([$this->line(1), $this->line(2)], [1]);

        $this->assertSame([2], array_map(fn ($d) => $d->lineId, $plan->toCreate));
        $this->assertSame([1], $plan->alreadyGenerated);
    }

    public function test_existing_ids_for_unknown_lines_are_ignored(): void
    {
        $plan = (new OfGenerationPlanner())->plan([$this->line(1)], [99]);

        $this->assertCount(1, $plan->toCreate);
    }

    public function test_service_and_resale_lines_are_undecided(): void
    {
        foreach ([K::Service, K::Purchased] as $kind) {
            $this->assertDomainError(
                OfEligibilityUndecided::CODE,
                fn () => (new OfGenerationPlanner())->plan([$this->line(1), $this->line(2, $kind)], []),
            );
        }
    }

    public function test_duplicate_line_ids_are_rejected(): void
    {
        $this->assertDomainError(InvalidOrderLine::CODE, fn () => (new OfGenerationPlanner())->plan([$this->line(1), $this->line(1)], []));
    }

    public function test_a_manufactured_line_needs_a_positive_quantity(): void
    {
        foreach (['0', '-1'] as $qty) {
            $this->assertDomainError(InvalidOrderLine::CODE, fn () => (new OfGenerationPlanner())->plan([$this->line(1, K::Manufactured, $qty)], []));
        }
    }

    public function test_an_order_with_only_customer_fabric_is_a_noop(): void
    {
        $plan = (new OfGenerationPlanner())->plan([$this->line(1, K::CustomerFabric)], []);

        $this->assertTrue($plan->isNoop());
        $this->assertSame([1], $plan->skippedCustomerFabric);
    }
}
