<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Enums\FabricOwnership;

/**
 * What a warehouse holds.
 * - Company: the company's own stock; the only kind stock is reserved from.
 * - CustomerGoods: goods that belong to a customer (their fabric); never mixed with company stock.
 * - Quarantine: company goods held back after a failed incoming check, until a decision is made.
 */
enum WarehouseKind: string
{
    case Company = 'company';
    case CustomerGoods = 'customer_goods';
    case Quarantine = 'quarantine';

    public function ownership(): FabricOwnership
    {
        return match ($this) {
            self::Company, self::Quarantine => FabricOwnership::Company,
            self::CustomerGoods => FabricOwnership::Customer,
        };
    }

    public function isReservable(): bool
    {
        return $this === self::Company;
    }
}
