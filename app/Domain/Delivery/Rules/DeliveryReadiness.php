<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Delivery\Enums\DeliveryBlocker;
use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Sales\Enums\SalesOrderStatus;

/**
 * Derived, never stored. The whole order is ready only when every
 * non-cancelled OF is Closed with a passed packaging check and no open
 * non-conformity. Customer fabric not yet returned/received, and orders
 * without any OF (service/resale lines, O18) are not decided here: an
 * order with no live OF is reported as NoManufacturingOrders.
 *
 * @param list<OfDeliveryState> $ofs
 */
final class DeliveryReadiness
{
    /** @param list<OfDeliveryState> $ofs */
    public static function evaluate(SalesOrderStatus $orderStatus, array $ofs): ReadinessResult
    {
        $issues = [];

        if ($orderStatus->isTerminal()) {
            $issues[] = new ReadinessIssue(DeliveryBlocker::OrderNotDeliverable);
        }

        $live = array_values(array_filter($ofs, static fn (OfDeliveryState $of): bool => $of->status !== OfStatus::Cancelled));

        if ($live === []) {
            $issues[] = new ReadinessIssue(DeliveryBlocker::NoManufacturingOrders);

            return new ReadinessResult($issues);
        }

        foreach ($live as $of) {
            if ($of->status !== OfStatus::Closed) {
                $issues[] = new ReadinessIssue(DeliveryBlocker::OfNotClosed, $of->ofNumber);
            } elseif (!$of->packagingCheckPassed) {
                $issues[] = new ReadinessIssue(DeliveryBlocker::PackagingCheckMissing, $of->ofNumber);
            }

            if ($of->hasOpenNonConformity) {
                $issues[] = new ReadinessIssue(DeliveryBlocker::OpenNonConformity, $of->ofNumber);
            }
        }

        return new ReadinessResult($issues);
    }
}
