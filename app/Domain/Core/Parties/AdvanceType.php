<?php

declare(strict_types=1);

namespace App\Domain\Core\Parties;

/** The advance asked of a customer by default: nothing, a share of the total, or a fixed amount. */
enum AdvanceType: string
{
    case None = 'none';
    case Percentage = 'percentage';
    case Fixed = 'fixed';
}
