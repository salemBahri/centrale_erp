<?php

declare(strict_types=1);

namespace App\Domain\Costing\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

/** No unit cost is ever assumed: valuation method and cost source are OPEN (O5). */
final class MissingUnitCost extends DomainRuleException
{
    public const CODE = 'MISSING_UNIT_COST';

    public static function forProduct(int $productId): self
    {
        return new self(self::CODE, "No unit cost was supplied for product {$productId}.", ['product_id' => $productId]);
    }
}
