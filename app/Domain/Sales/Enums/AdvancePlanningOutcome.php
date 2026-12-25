<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

enum AdvancePlanningOutcome: string
{
    case Allowed = 'allowed';
    case AllowedWithWarning = 'allowed_with_warning';
    case AllowedByOverride = 'allowed_by_override';
    case Blocked = 'blocked';
}
