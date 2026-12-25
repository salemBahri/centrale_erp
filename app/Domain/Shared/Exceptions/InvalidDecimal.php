<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidDecimal extends DomainRuleException
{
    public const CODE = 'INVALID_DECIMAL';

    public static function forValue(string $value): self
    {
        return new self(self::CODE, "'{$value}' is not a valid decimal string.", ['value' => $value]);
    }
}
