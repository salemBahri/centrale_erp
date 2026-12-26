<?php

namespace App\Actions\Inventory;

/**
 * What a person fills in when creating or editing an item. Prices are text
 * with up to 3 decimals ("12.500"); empty or null means unknown.
 */
final readonly class ItemDetails
{
    /** @param array<string, ?string> $names by language: ar, fr, en */
    public function __construct(
        public array $names,
        public bool $canBePurchased,
        public bool $canBeSold,
        public bool $tracksStock = true,
        public ?string $salePrice = null,
        public ?string $standardCost = null,
        public bool $isActive = true,
    ) {}
}
