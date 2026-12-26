<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class WarehouseOwnershipMismatch extends DomainRuleException
{
    public const CODE = 'WAREHOUSE_OWNERSHIP_MISMATCH';

    public static function forCompanyGoodsInCustomerWarehouse(): self
    {
        return new self(
            self::CODE,
            "Company goods cannot be received into a warehouse that holds customers' goods.",
            ['reason' => 'company_goods_in_customer_warehouse'],
        );
    }
}
