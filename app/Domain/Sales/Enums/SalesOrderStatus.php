<?php

declare(strict_types=1);

namespace App\Domain\Sales\Enums;

enum SalesOrderStatus: string
{
    case Confirmed = 'confirmed';
    case InProduction = 'in_production';
    case ReadyForDelivery = 'ready_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this === self::Delivered || $this === self::Cancelled;
    }

    public function hasProductionStarted(): bool
    {
        return match ($this) {
            self::InProduction, self::ReadyForDelivery, self::Delivered => true,
            default => false,
        };
    }
}
