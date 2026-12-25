<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Delivery\Enums\DeliveryBlocker;

final readonly class ReadinessIssue
{
    public function __construct(
        public DeliveryBlocker $blocker,
        public ?string $ofNumber = null,
    ) {}
}
