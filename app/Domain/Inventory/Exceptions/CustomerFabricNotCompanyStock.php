<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class CustomerFabricNotCompanyStock extends DomainRuleException
{
    public const CODE = 'CUSTOMER_FABRIC_NOT_COMPANY_STOCK';

    public static function forReceipt(): self
    {
        return new self(self::CODE, 'Customer-owned fabric is tracked separately and never becomes company stock.');
    }
}
