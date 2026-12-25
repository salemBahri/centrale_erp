<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Money\Money;

final readonly class TimeCostLine
{
    public function __construct(
        public string $key,
        public int $minutes,
        public Money $hourlyRate,
        public Money $cost,
    ) {}
}
