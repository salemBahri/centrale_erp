<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidItem extends DomainRuleException
{
    public const CODE = 'INVALID_ITEM';

    public static function noName(): self
    {
        return new self(self::CODE, 'An item needs a name in at least one language.', ['reason' => 'no_name']);
    }

    public static function nameTooLong(string $locale): self
    {
        return new self(
            self::CODE,
            "The {$locale} name is longer than 150 characters.",
            ['reason' => 'name_too_long', 'locale' => $locale],
        );
    }

    public static function negativeAmount(string $field): self
    {
        return new self(self::CODE, "{$field} cannot be negative.", ['reason' => 'negative_amount', 'field' => $field]);
    }

    public static function unitInactive(string $unit): self
    {
        return new self(self::CODE, "Unit '{$unit}' is no longer in use.", ['reason' => 'unit_inactive', 'unit' => $unit]);
    }

    public static function badPrefix(string $prefix): self
    {
        return new self(
            self::CODE,
            "The code prefix '{$prefix}' must be 1 to 6 capital letters or digits.",
            ['reason' => 'bad_prefix', 'prefix' => $prefix],
        );
    }

    public static function badCodeWidth(int $width): self
    {
        return new self(self::CODE, "The code number width {$width} is out of range.", ['reason' => 'bad_width', 'width' => $width]);
    }

    public static function badSequence(int $sequence): self
    {
        return new self(self::CODE, "The sequence number {$sequence} is not valid.", ['reason' => 'bad_sequence', 'sequence' => $sequence]);
    }
}
