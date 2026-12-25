<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Domain\Shared\Quantity\Quantity;

final class ReservationExceeded extends DomainRuleException
{
    public const CODE = 'RESERVATION_EXCEEDED';

    public static function of(Quantity $requested, Quantity $remaining): self
    {
        return new self(
            self::CODE,
            "Cannot consume {$requested} from the reservation: only {$remaining} remains.",
            ['requested' => $requested->value(), 'remaining' => $remaining->value()],
        );
    }
}
