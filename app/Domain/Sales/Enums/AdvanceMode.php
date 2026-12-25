<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

enum AdvanceMode: string
{
    case None = 'none';
    case Percentage = 'percentage';
    case Fixed = 'fixed';
}
