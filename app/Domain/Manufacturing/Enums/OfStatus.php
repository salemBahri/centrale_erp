<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Enums;

enum OfStatus: string
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Blocked = 'blocked';
    case Completed = 'completed';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this === self::Closed || $this === self::Cancelled;
    }

    /** Active = not finished yet. Used by the "no delete with active OFs" rule. */
    public function isActive(): bool
    {
        return !$this->isTerminal();
    }

    public function hasProductionStarted(): bool
    {
        return match ($this) {
            self::InProgress, self::Blocked, self::Completed, self::Closed => true,
            default => false,
        };
    }
}
