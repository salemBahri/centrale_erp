<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;

final readonly class OfCancellationInput
{
    public function __construct(
        public int $ofId,
        public OfStatus $status,
    ) {}
}
