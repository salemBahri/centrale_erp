<?php

declare(strict_types=1);

namespace App\Domain\Settings\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class UnknownSetting extends DomainRuleException
{
    public const CODE = 'UNKNOWN_SETTING';

    public static function forKey(string $key): self
    {
        return new self(self::CODE, "'{$key}' is not a known setting.", ['key' => $key]);
    }
}
