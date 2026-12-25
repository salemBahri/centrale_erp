<?php

declare(strict_types=1);

namespace App\Domain\Sales\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidAdvanceTerms extends DomainRuleException
{
    public const CODE = 'INVALID_ADVANCE_TERMS';

    public static function forPercent(string $percent): self
    {
        return new self(self::CODE, "Advance percentage '{$percent}' must be greater than 0 and at most 100.", ['percent' => $percent]);
    }

    public static function forFixed(string $amount): self
    {
        return new self(self::CODE, "Fixed advance '{$amount}' must be greater than zero.", ['amount' => $amount]);
    }
}
