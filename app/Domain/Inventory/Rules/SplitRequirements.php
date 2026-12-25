<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Rules;

final readonly class SplitRequirements
{
    /**
     * @param list<ReservationRequest> $company  to be reserved from company stock
     * @param list<ComponentRequirement> $customer tracked separately, never reserved from stock
     */
    public function __construct(
        public array $company,
        public array $customer,
    ) {}
}
