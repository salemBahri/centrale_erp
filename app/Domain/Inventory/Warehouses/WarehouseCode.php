<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;

/** The short code of a warehouse (MAIN, DEPO1): 2 to 10 capital letters or digits, fixed once given. */
final readonly class WarehouseCode
{
    public const PATTERN = '/^[A-Z0-9]{2,10}$/';

    private function __construct(public string $value) {}

    public static function of(string $raw): self
    {
        $value = strtoupper(trim($raw));

        if (preg_match(self::PATTERN, $value) !== 1) {
            throw InvalidWarehouse::badCode($raw);
        }

        return new self($value);
    }
}
