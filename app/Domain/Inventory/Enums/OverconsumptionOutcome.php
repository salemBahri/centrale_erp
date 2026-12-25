<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum OverconsumptionOutcome: string
{
    case Within = 'within';
    case ExceededWarned = 'exceeded_warned';
    case ExceededBlocked = 'exceeded_blocked';
    case ExceededOverridden = 'exceeded_overridden';
}
