<?php

declare(strict_types=1);

namespace App\Domain\Delivery\Exceptions;

use App\Domain\Delivery\Rules\ReadinessResult;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class DeliveryNotReady extends DomainRuleException
{
    public const CODE = 'DELIVERY_NOT_READY';

    public static function because(ReadinessResult $result): self
    {
        $codes = implode(',', array_map(static fn ($i): string => $i->blocker->value, $result->issues));

        return new self(self::CODE, "The order cannot be delivered yet: {$codes}.", ['blockers' => $codes]);
    }
}
