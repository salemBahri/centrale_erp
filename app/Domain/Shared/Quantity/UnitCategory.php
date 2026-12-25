<?php

declare(strict_types=1);

namespace App\Domain\Shared\Quantity;

/**
 * What a unit measures. Only units of the same category convert into each
 * other (cm into m, never kg into m).
 */
enum UnitCategory: string
{
    case Count = 'count';
    case Length = 'length';
    case Area = 'area';
    case Volume = 'volume';
    case Mass = 'mass';
}
