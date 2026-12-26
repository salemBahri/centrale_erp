<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Items;

use App\Domain\Inventory\Exceptions\InvalidItem;
use App\Domain\Shared\Money\Currency;
use App\Domain\Shared\Money\Money;

/**
 * Selling price and standard cost, in the company currency with 3 decimals.
 * Either can be unknown (null). They are independent: neither is computed
 * from the other.
 */
final readonly class ItemPrices
{
    private function __construct(
        public ?Money $salePrice,
        public ?Money $standardCost,
    ) {}

    public static function of(?string $salePrice, ?string $standardCost): self
    {
        return new self(
            self::money('sale_price', $salePrice),
            self::money('standard_cost', $standardCost),
        );
    }

    private static function money(string $field, ?string $amount): ?Money
    {
        if ($amount === null || trim($amount) === '') {
            return null;
        }

        $money = Money::of(trim($amount), Currency::TND);

        if ($money->isNegative()) {
            throw InvalidItem::negativeAmount($field);
        }

        return $money;
    }
}
