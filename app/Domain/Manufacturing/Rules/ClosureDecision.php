<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Manufacturing\Enums\ClosureBlocker;
use App\Domain\Manufacturing\Exceptions\OfClosureBlocked;
use App\Domain\Manufacturing\Workflows\OfWorkflow;

final readonly class ClosureDecision
{
    /** @param list<ClosureBlocker> $blockers */
    public function __construct(
        public bool $alreadyClosed,
        public array $blockers,
    ) {}

    public function canClose(): bool
    {
        return !$this->alreadyClosed && $this->blockers === [];
    }

    public function assertCanClose(): void
    {
        if ($this->blockers !== []) {
            throw OfClosureBlocked::because($this->blockers);
        }
    }

    /** @return array<string, bool> guard facts of Completed -> Closed */
    public function facts(): array
    {
        return [
            OfWorkflow::FACT_NO_OPEN_NONCONFORMITY => !in_array(ClosureBlocker::OpenNonConformity, $this->blockers, true),
            OfWorkflow::FACT_PACKAGING_CHECK_PASSED => !in_array(ClosureBlocker::PackagingCheckNotPassed, $this->blockers, true),
        ];
    }
}
