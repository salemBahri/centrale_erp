<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Warehouses;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;

/** The name people see: 1 to 150 characters. */
final readonly class WarehouseName
{
    public const MAX_LENGTH = 150;

    private function __construct(public string $value) {}

    public static function of(string $raw): self
    {
        $value = trim($raw);

        if ($value === '') {
            throw InvalidWarehouse::noName();
        }

        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw InvalidWarehouse::nameTooLong();
        }

        return new self($value);
    }
}
