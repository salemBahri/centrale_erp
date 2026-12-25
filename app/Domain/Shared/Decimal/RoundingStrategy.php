<?php

declare(strict_types=1);

namespace App\Domain\Shared\Decimal;

interface RoundingStrategy
{
    /**
     * Receives a valid decimal string with more than $scale decimals and
     * must return a decimal string with at most $scale decimals.
     */
    public function round(string $value, int $scale): string;
}
