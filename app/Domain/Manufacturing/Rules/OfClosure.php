<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Inventory\Exceptions\InvalidReservation;
use App\Domain\Inventory\Reservation;
use App\Domain\Inventory\Rules\OverconsumptionConfig;
use App\Domain\Inventory\Rules\ReservationClosure;
use App\Domain\Inventory\StockLevel;
use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Manufacturing\Workflows\OfWorkflow;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;
use App\Domain\Shared\StateMachine\TransitionContext;

/**
 * Builds everything closing an OF implies, or refuses as a whole:
 * the Completed -> Closed transition, the release of every unused
 * reservation, ONE finished-goods receipt, and the variance report.
 * Closing an already closed OF returns an empty plan (no second receipt).
 */
final class OfClosure
{
    public function __construct(
        private OfClosureGuard $guard = new OfClosureGuard(),
        private OfWorkflow $workflow = new OfWorkflow(),
        private ReservationClosure $reservationClosure = new ReservationClosure(),
    ) {}

    /** Available at any status, so variances can be reviewed before closing. */
    public function varianceReport(OfClosureInput $of, ?OverconsumptionConfig $config = null): VarianceReport
    {
        return VarianceReport::build($of->plannedMaterials, $of->actualMaterials, $of->plannedMinutes, $of->actualMinutes, $config);
    }

    /**
     * @param list<Reservation> $reservations
     * @param array<int, StockLevel> $rawLevels productId => raw-material level
     */
    public function plan(
        OfClosureInput $of,
        array $reservations,
        array $rawLevels,
        StockLevel $finishedGoodsLevel,
        TransitionContext $context,
        ?OverconsumptionConfig $config = null,
    ): ClosurePlan {
        if (!$context->hasAnyPermission([Permission::OF_CLOSE])) {
            throw PermissionDenied::forAction('close_of', Permission::OF_CLOSE);
        }

        $variance = $this->varianceReport($of, $config);
        $decision = $this->guard->evaluate($of);

        if ($decision->alreadyClosed) {
            return new ClosurePlan(true, null, [], $rawLevels, null, $finishedGoodsLevel, $variance);
        }

        $decision->assertCanClose();

        $history = $this->workflow->apply(
            OfStatus::Completed,
            OfStatus::Closed,
            new TransitionContext(
                $context->permissions,
                $context->at,
                $context->actorId,
                $context->reason,
                array_merge($context->facts, $decision->facts()),
            ),
        );

        $levels = $rawLevels;
        $releases = [];

        foreach ($reservations as $reservation) {
            if ($reservation->ofId !== $of->ofId) {
                throw InvalidReservation::because('the reservation belongs to another OF');
            }

            $current = $levels[$reservation->productId] ?? StockLevel::empty($reservation->reserved->unit());
            $result = $this->reservationClosure->release($current, $reservation);
            $levels[$reservation->productId] = $result->level;
            $releases[] = $result;
        }

        return new ClosurePlan(
            false,
            $history,
            $releases,
            $levels,
            new FinishedGoodsReceipt($of->ofId, $of->productId, $of->quantity),
            $finishedGoodsLevel->receive($of->quantity),
            $variance,
        );
    }
}
