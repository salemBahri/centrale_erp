<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidSettingValue extends DomainRuleException
{
    public const CODE = 'INVALID_SETTING_VALUE';

    public static function for(string $key, string $value): self
    {
        return new self(self::CODE, "'{$value}' is not a valid value for setting '{$key}'.", ['key' => $key, 'value' => $value]);
    }
}
