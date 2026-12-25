<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

use App\Domain\Inventory\Enums\OverconsumptionOutcome;
use App\Domain\Shared\Quantity\Quantity;

final readonly class OverconsumptionDecision
{
    public function __construct(
        public OverconsumptionOutcome $outcome,
        public Quantity $excess,
        public ?string $overrideActorId = null,
        public ?string $overrideReason = null,
    ) {}

    public function exceedsThreshold(): bool
    {
        return $this->outcome !== OverconsumptionOutcome::Within;
    }

    public function allowsConsumption(): bool
    {
        return $this->outcome !== OverconsumptionOutcome::ExceededBlocked;
    }
}
