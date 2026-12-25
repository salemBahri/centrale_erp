<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Enums;

enum WorkOrderStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Blocked = 'blocked';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this === self::Done || $this === self::Cancelled;
    }
}
