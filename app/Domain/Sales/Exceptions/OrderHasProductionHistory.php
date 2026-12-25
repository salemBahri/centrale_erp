<?php

declare(strict_types=1);

namespace App\Domain\Sales\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class OrderHasProductionHistory extends DomainRuleException
{
    public const CODE = 'ORDER_HAS_PRODUCTION_HISTORY';

    public static function closedOfs(): self
    {
        return new self(self::CODE, 'The order has closed manufacturing orders; its history must be kept.');
    }
}
