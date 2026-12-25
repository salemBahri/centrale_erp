<?php

declare(strict_types=1);

namespace App\Domain\Sales\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidPricing extends DomainRuleException
{
    public const CODE = 'INVALID_PRICING';

    public static function negativePrice(string $price): self
    {
        return new self(self::CODE, "The selling price cannot be negative, got {$price}.", ['price' => $price]);
    }
}
