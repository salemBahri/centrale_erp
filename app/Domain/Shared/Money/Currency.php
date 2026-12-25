<?php

declare(strict_types=1);

namespace App\Domain\Shared\Money;

enum Currency: string
{
    case TND = 'TND';
    case EUR = 'EUR';
    case USD = 'USD';
}
