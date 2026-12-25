<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class SettingMissing extends DomainRuleException
{
    public const CODE = 'SETTING_MISSING';

    public static function for(string $key): self
    {
        return new self(self::CODE, "Setting '{$key}' is not configured.", ['key' => $key]);
    }
}
