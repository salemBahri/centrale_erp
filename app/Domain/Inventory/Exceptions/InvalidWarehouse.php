<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidWarehouse extends DomainRuleException
{
    public const CODE = 'INVALID_WAREHOUSE';

    public static function badCode(string $code): self
    {
        return new self(
            self::CODE,
            "The warehouse code '{$code}' must be 2 to 10 capital letters or digits.",
            ['reason' => 'bad_code', 'code' => $code],
        );
    }

    public static function duplicateCode(string $code): self
    {
        return new self(self::CODE, "A warehouse with the code '{$code}' already exists.", ['reason' => 'duplicate_code', 'code' => $code]);
    }

    public static function noName(): self
    {
        return new self(self::CODE, 'A warehouse needs a name.', ['reason' => 'no_name']);
    }

    public static function nameTooLong(): self
    {
        return new self(self::CODE, 'The warehouse name is longer than 150 characters.', ['reason' => 'name_too_long']);
    }

    public static function defaultMissing(string $code): self
    {
        return new self(
            self::CODE,
            "The default receiving warehouse '{$code}' does not exist.",
            ['reason' => 'default_missing', 'code' => $code],
        );
    }

    public static function defaultInactive(string $code): self
    {
        return new self(
            self::CODE,
            "The default receiving warehouse '{$code}' is no longer in use.",
            ['reason' => 'default_inactive', 'code' => $code],
        );
    }

    public static function defaultWrongKind(string $code, string $kind): self
    {
        return new self(
            self::CODE,
            "The default receiving warehouse '{$code}' must hold company stock, not {$kind}.",
            ['reason' => 'default_wrong_kind', 'code' => $code, 'kind' => $kind],
        );
    }

    public static function cannotDeactivateDefault(string $code): self
    {
        return new self(
            self::CODE,
            "'{$code}' is the default receiving warehouse: choose another one before deactivating it.",
            ['reason' => 'is_default', 'code' => $code],
        );
    }
}
