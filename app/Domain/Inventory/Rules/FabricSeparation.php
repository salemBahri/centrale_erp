<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Enums\FabricOwnership;
use App\Domain\Inventory\Exceptions\CustomerFabricNotCompanyStock;

/**
 * Company fabric and customer-owned fabric never mix: customer fabric is
 * not reserved from company stock, not valued, and never received into it.
 */
final class FabricSeparation
{
    /** @param list<ComponentRequirement> $components */
    public function split(array $components): SplitRequirements
    {
        $company = [];
        $customer = [];

        foreach ($components as $component) {
            if ($component->ownership === FabricOwnership::Customer) {
                $customer[] = $component;
            } else {
                $company[] = new ReservationRequest($component->productId, $component->quantity);
            }
        }

        return new SplitRequirements($company, $customer);
    }

    public function assertCompanyStock(FabricOwnership $ownership): void
    {
        if ($ownership === FabricOwnership::Customer) {
            throw CustomerFabricNotCompanyStock::forReceipt();
        }
    }
}
