<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case PartiallyConsumed = 'partially_consumed';
    case Consumed = 'consumed';
    case Released = 'released';

    public function isTerminal(): bool
    {
        return $this === self::Consumed || $this === self::Released;
    }
}
