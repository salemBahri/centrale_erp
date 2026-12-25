<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Manufacturing\Exceptions\InvalidOrderLine;
use App\Domain\Manufacturing\Exceptions\OfEligibilityUndecided;
use App\Domain\Sales\Enums\OrderLineKind;

/**
 * Decides which OFs an order confirmation must create: one per
 * manufactured line, none for customer fabric, and nothing for a line that
 * already has one (so confirming twice creates no duplicates). The database
 * unique key on the line id stays the last line of defence.
 */
final class OfGenerationPlanner
{
    /**
     * @param list<OrderLineInput> $lines
     * @param list<int> $existingLineIds lines that already have an OF
     */
    public function plan(array $lines, array $existingLineIds): OfGenerationPlan
    {
        $seen = [];

        foreach ($lines as $line) {
            if (isset($seen[$line->lineId])) {
                throw InvalidOrderLine::duplicate($line->lineId);
            }

            $seen[$line->lineId] = true;
        }

        $existing = array_flip($existingLineIds);
        $toCreate = [];
        $already = [];
        $skipped = [];

        foreach ($lines as $line) {
            if ($line->kind === OrderLineKind::CustomerFabric) {
                $skipped[] = $line->lineId;

                continue;
            }

            if ($line->kind !== OrderLineKind::Manufactured) {
                throw OfEligibilityUndecided::forLine($line->lineId, $line->kind);
            }

            if (!$line->quantity->isPositive()) {
                throw InvalidOrderLine::nonPositiveQuantity($line->lineId);
            }

            if (isset($existing[$line->lineId])) {
                $already[] = $line->lineId;

                continue;
            }

            $toCreate[] = new OfDraft($line->lineId, $line->productId, $line->quantity);
        }

        return new OfGenerationPlan($toCreate, $already, $skipped);
    }
}
