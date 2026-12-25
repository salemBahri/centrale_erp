<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Rules;

use App\Domain\Delivery\Enums\DeliveryBlocker;

final readonly class ReadinessResult
{
    /** @param list<ReadinessIssue> $issues */
    public function __construct(public array $issues) {}

    public function isReady(): bool
    {
        return $this->issues === [];
    }

    public function has(DeliveryBlocker $blocker): bool
    {
        foreach ($this->issues as $issue) {
            if ($issue->blocker === $blocker) {
                return true;
            }
        }

        return false;
    }
}
