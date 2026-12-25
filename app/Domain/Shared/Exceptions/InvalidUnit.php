<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class InvalidUnit extends DomainRuleException
{
    public const CODE = 'INVALID_UNIT';

    public static function forCode(string $code): self
    {
        return new self(self::CODE, "'{$code}' is not a valid unit code.", ['code' => $code]);
    }
}
