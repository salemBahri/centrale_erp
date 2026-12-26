<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidUnitDefinition extends DomainRuleException
{
    public const CODE = 'INVALID_UNIT_DEFINITION';

    public static function badFactor(string $code, string $factor): self
    {
        return new self(
            self::CODE,
            "Unit '{$code}': the factor '{$factor}' must be a positive number with at most 8 decimals.",
            ['unit' => $code, 'reason' => 'factor', 'factor' => $factor],
        );
    }

    public static function baseFactor(string $code): self
    {
        return new self(
            self::CODE,
            "Unit '{$code}': the base unit of a category must have a factor of 1.",
            ['unit' => $code, 'reason' => 'base_factor'],
        );
    }

    public static function duplicate(string $code): self
    {
        return new self(self::CODE, "Unit '{$code}' is defined twice.", ['unit' => $code, 'reason' => 'duplicate']);
    }

    public static function twoBases(string $category): self
    {
        return new self(
            self::CODE,
            "Category '{$category}' has more than one base unit.",
            ['category' => $category, 'reason' => 'two_bases'],
        );
    }

    public static function noBase(string $category): self
    {
        return new self(
            self::CODE,
            "Category '{$category}' has units but no base unit.",
            ['category' => $category, 'reason' => 'no_base'],
        );
    }

    public static function noName(string $code): self
    {
        return new self(self::CODE, "Unit '{$code}' needs a name in at least one language.", ['unit' => $code, 'reason' => 'no_name']);
    }

    public static function nameTooLong(string $code): self
    {
        return new self(self::CODE, "A name of unit '{$code}' is longer than 100 characters.", ['unit' => $code, 'reason' => 'name_too_long']);
    }

    public static function badSymbol(string $code): self
    {
        return new self(
            self::CODE,
            "The symbol of unit '{$code}' must be 1 to 16 characters without spaces.",
            ['unit' => $code, 'reason' => 'bad_symbol'],
        );
    }

    public static function baseUnitInactive(string $code): self
    {
        return new self(
            self::CODE,
            "'{$code}' is the base unit of its category and cannot be switched off.",
            ['unit' => $code, 'reason' => 'base_unit_inactive'],
        );
    }
}
