<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Inventory\Exceptions\WarehouseNotReservable;
use App\Domain\Inventory\Exceptions\WarehouseOwnershipMismatch;
use App\Domain\Inventory\Rules\FabricSeparation;

/**
 * What each kind of warehouse may receive and give. Customer goods and
 * company stock never mix; only company stock is reserved from.
 */
final class WarehouseRules
{
    public function assertReceiptAllowed(WarehouseKind $kind, FabricOwnership $ownership): void
    {
        if ($kind->ownership() === FabricOwnership::Company) {
            (new FabricSeparation())->assertCompanyStock($ownership);

            return;
        }

        if ($ownership === FabricOwnership::Company) {
            throw WarehouseOwnershipMismatch::forCompanyGoodsInCustomerWarehouse();
        }
    }

    public function assertReservable(WarehouseKind $kind): void
    {
        if (!$kind->isReservable()) {
            throw WarehouseNotReservable::of($kind);
        }
    }
}
