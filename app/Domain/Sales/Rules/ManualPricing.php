<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Sales\Exceptions\InvalidPricing;
use App\Domain\Shared\Exceptions\CurrencyMismatch;
use App\Domain\Shared\Money\Money;

/**
 * The selling price and the margin are typed in by a person. This class
 * only checks them; nothing is derived from costs, and nothing derives
 * them (CONFIRMED).
 */
final readonly class ManualPricing
{
    public function __construct(
        public Money $sellingPrice,
        public Money $margin,
    ) {
        if ($sellingPrice->isNegative()) {
            throw InvalidPricing::negativePrice((string) $sellingPrice);
        }

        if ($sellingPrice->currency() !== $margin->currency()) {
            throw CurrencyMismatch::between($sellingPrice->currency(), $margin->currency());
        }
    }
}
