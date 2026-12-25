<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Exceptions\CorrectionBelowReserved;
use App\Domain\Inventory\Exceptions\InvalidStockMovement;
use App\Domain\Inventory\StockLevel;
use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Exceptions\ReasonRequired;
use App\Domain\Shared\Permission;
use App\Domain\Shared\Quantity\Quantity;

/**
 * Only an actor holding stock.correct (the stock manager) may correct a
 * quantity, always with a reason. A correction sets the physical quantity
 * and never touches reservations, so it cannot go below what is reserved.
 */
final class StockCorrectionRule
{
    /** @param list<string> $permissions */
    public function apply(StockLevel $level, Quantity $newPhysical, string $actorId, array $permissions, ?string $reason): StockCorrection
    {
        if (!in_array(Permission::STOCK_CORRECT, $permissions, true)) {
            throw PermissionDenied::forAction('correct_stock', Permission::STOCK_CORRECT);
        }

        if ($reason === null || trim($reason) === '') {
            throw ReasonRequired::forAction('correct_stock');
        }

        if ($newPhysical->isNegative()) {
            throw InvalidStockMovement::negativeStock($newPhysical);
        }

        if ($newPhysical->isLessThan($level->reserved)) {
            throw CorrectionBelowReserved::of($newPhysical, $level->reserved);
        }

        return new StockCorrection(
            $level,
            new StockLevel($newPhysical, $level->reserved),
            $newPhysical->subtract($level->physical),
            trim($reason),
            $actorId,
        );
    }
}
