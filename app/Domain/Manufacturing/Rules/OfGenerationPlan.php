<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

final readonly class OfGenerationPlan
{
    /**
     * @param list<OfDraft> $toCreate
     * @param list<int> $alreadyGenerated     line ids that already have an OF
     * @param list<int> $skippedCustomerFabric line ids that never get an OF
     */
    public function __construct(
        public array $toCreate,
        public array $alreadyGenerated,
        public array $skippedCustomerFabric,
    ) {}

    public function isNoop(): bool
    {
        return $this->toCreate === [];
    }
}
