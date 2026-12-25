<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Money\Money;

/** Minutes of one operation and the hourly rate applied to it. The rate source (O9) is the caller's. */
final readonly class TimedOperation
{
    public function __construct(
        public string $key,
        public int $minutes,
        public Money $hourlyRate,
    ) {}
}
