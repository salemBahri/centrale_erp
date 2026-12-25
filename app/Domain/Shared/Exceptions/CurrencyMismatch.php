<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use App\Domain\Shared\Money\Currency;

final class CurrencyMismatch extends DomainRuleException
{
    public const CODE = 'CURRENCY_MISMATCH';

    public static function between(Currency $left, Currency $right): self
    {
        return new self(
            self::CODE,
            "Cannot combine {$left->value} with {$right->value}; no conversion rule exists.",
            ['left' => $left->value, 'right' => $right->value],
        );
    }
}
