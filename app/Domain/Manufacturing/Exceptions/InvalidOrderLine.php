<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidOrderLine extends DomainRuleException
{
    public const CODE = 'INVALID_ORDER_LINE';

    public static function duplicate(int $lineId): self
    {
        return new self(self::CODE, "Order line {$lineId} appears more than once.", ['line_id' => $lineId]);
    }

    public static function nonPositiveQuantity(int $lineId): self
    {
        return new self(self::CODE, "Manufactured line {$lineId} must have a quantity greater than zero.", ['line_id' => $lineId]);
    }
}
