<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Enums;

enum ClosureBlocker: string
{
    case NotCompleted = 'not_completed';
    case OfCancelled = 'of_cancelled';
    case OpenNonConformity = 'open_non_conformity';
    case PackagingCheckNotPassed = 'packaging_check_not_passed';
}
