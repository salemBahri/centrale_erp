<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class PartialDeliveryNotAllowed extends DomainRuleException
{
    public const CODE = 'PARTIAL_DELIVERY_NOT_ALLOWED';

    public static function forOrder(int $issued, int $total): self
    {
        return new self(
            self::CODE,
            "Only {$issued} of {$total} finished-goods issues exist: an order is delivered whole or not at all.",
            ['issued' => $issued, 'total' => $total],
        );
    }
}
