<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

final class RoundingRequired extends DomainRuleException
{
    public const CODE = 'ROUNDING_REQUIRED';

    public static function for(string $value, int $scale): self
    {
        return new self(
            self::CODE,
            "Value {$value} needs rounding to {$scale} decimals, but no rounding rule is configured.",
            ['value' => $value, 'scale' => $scale],
        );
    }

    public static function badStrategyResult(string $value, int $scale, string $result): self
    {
        return new self(
            self::CODE,
            "Rounding strategy returned {$result} for {$value}, which exceeds {$scale} decimals.",
            ['value' => $value, 'scale' => $scale, 'result' => $result],
        );
    }
}
