<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Inventory\Rules\Shortage;
use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Quantity\Quantity;

final class InsufficientStock extends DomainRuleException
{
    public const CODE = 'INSUFFICIENT_STOCK';

    public static function of(Quantity $required, Quantity $available): self
    {
        return new self(
            self::CODE,
            "Insufficient stock: need {$required}, available {$available}.",
            ['required' => $required->value(), 'available' => $available->value()],
        );
    }

    /** @param list<Shortage> $shortages */
    public static function forShortages(array $shortages): self
    {
        $parts = [];
        $ids = [];

        foreach ($shortages as $s) {
            $parts[] = "product {$s->productId}: need {$s->required}, available {$s->available}";
            $ids[] = $s->productId;
        }

        return new self(self::CODE, 'Insufficient stock - ' . implode('; ', $parts) . '.', ['product_ids' => implode(',', $ids)]);
    }
}
