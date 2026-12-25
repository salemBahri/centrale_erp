<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Delivery\Events\OrderDelivered;
use App\Domain\Inventory\Enums\OverconsumptionOutcome;
use App\Domain\Manufacturing\Events\OverconsumptionDetected;
use App\Domain\Sales\Events\SalesOrderCancelled;
use App\Domain\Shared\Events\DomainEvent;
use App\Domain\Shared\Quantity\Quantity;
use App\Domain\Shared\Quantity\Unit;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class DomainEventsTest extends TestCase
{
    /** @return list<class-string> the events named in the design document */
    private function expected(): array
    {
        return [
            'App\\Domain\\Sales\\Events\\QuoteAccepted',
            'App\\Domain\\Sales\\Events\\SalesOrderConfirmed',
            'App\\Domain\\Sales\\Events\\SalesOrderCancelled',
            'App\\Domain\\Sales\\Events\\SalesOrderReadyForDelivery',
            'App\\Domain\\Manufacturing\\Events\\ManufacturingOrderCreated',
            'App\\Domain\\Manufacturing\\Events\\ManufacturingOrderPlanned',
            'App\\Domain\\Manufacturing\\Events\\ManufacturingOrderClosed',
            'App\\Domain\\Manufacturing\\Events\\WorkOrderStarted',
            'App\\Domain\\Manufacturing\\Events\\WorkOrderPaused',
            'App\\Domain\\Manufacturing\\Events\\WorkOrderResumed',
            'App\\Domain\\Manufacturing\\Events\\WorkOrderCompleted',
            'App\\Domain\\Manufacturing\\Events\\WorkOrderBlocked',
            'App\\Domain\\Manufacturing\\Events\\MaterialConsumed',
            'App\\Domain\\Manufacturing\\Events\\OverconsumptionDetected',
            'App\\Domain\\Inventory\\Events\\StockReserved',
            'App\\Domain\\Inventory\\Events\\ReservationReleased',
            'App\\Domain\\Inventory\\Events\\StockAdjusted',
            'App\\Domain\\Quality\\Events\\NonConformityOpened',
            'App\\Domain\\Quality\\Events\\NonConformityResolved',
            'App\\Domain\\Purchasing\\Events\\GoodsReceived',
            'App\\Domain\\Purchasing\\Events\\IncomingCheckFailed',
            'App\\Domain\\Delivery\\Events\\OrderDelivered',
            'App\\Domain\\Receivables\\Events\\AdvanceReceived',
            'App\\Domain\\Receivables\\Events\\PaymentRecorded',
            'App\\Domain\\Documents\\Events\\DocumentIssued',
            'App\\Domain\\Settings\\Events\\SettingChanged',
            'App\\Domain\\Migration\\Events\\ImportBatchCompleted',
        ];
    }

    public function test_every_event_of_the_design_exists_and_is_a_plain_immutable_fact(): void
    {
        foreach ($this->expected() as $class) {
            $this->assertTrue(class_exists($class), "{$class} is missing.");

            $reflection = new ReflectionClass($class);
            $this->assertTrue($reflection->isFinal(), "{$class} must be final.");
            $this->assertTrue($reflection->isReadOnly(), "{$class} must be readonly.");
            $this->assertTrue($reflection->implementsInterface(DomainEvent::class), "{$class} must implement DomainEvent.");

            $parameters = $reflection->getConstructor()->getParameters();
            $this->assertSame('occurredAt', end($parameters)->getName(), "{$class} must end with occurredAt.");
        }
    }

    public function test_no_event_exists_outside_the_design(): void
    {
        $files = array_filter(
            glob(dirname(__DIR__, 4) . '/app/Domain/*/Events/*.php'),
            static fn (string $file): bool => basename($file) !== 'DomainEvent.php',
        );

        $this->assertCount(count($this->expected()), $files);
    }

    public function test_events_carry_their_facts(): void
    {
        $at = new DateTimeImmutable('2027-01-05 10:00:00');

        $delivered = new OrderDelivered(7, [10, 11], $at);
        $this->assertSame([7, [10, 11], $at], [$delivered->orderId, $delivered->ofIds, $delivered->occurredAt]);

        $cancelled = new SalesOrderCancelled(7, true, 'client withdrew', 'u1', $at);
        $this->assertTrue($cancelled->afterProductionStart);
        $this->assertSame('client withdrew', $cancelled->reason);

        $excess = new OverconsumptionDetected(1, 2, Quantity::of('3', new Unit('m')), OverconsumptionOutcome::ExceededBlocked, $at);
        $this->assertSame('3.0000', $excess->excess->value());
        $this->assertSame(OverconsumptionOutcome::ExceededBlocked, $excess->outcome);
    }
}
