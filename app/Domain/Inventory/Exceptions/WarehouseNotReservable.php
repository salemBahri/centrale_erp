<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class WarehouseNotReservable extends DomainRuleException
{
    public const CODE = 'WAREHOUSE_NOT_RESERVABLE';

    public static function of(WarehouseKind $kind): self
    {
        return new self(
            self::CODE,
            "Stock cannot be reserved from a {$kind->value} warehouse.",
            ['kind' => $kind->value],
        );
    }
}
