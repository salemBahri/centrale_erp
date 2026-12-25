<?php

declare(strict_types=1);

namespace App\Domain\Sales\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class OrderHasActiveOfs extends DomainRuleException
{
    public const CODE = 'ORDER_HAS_ACTIVE_OFS';

    public static function count(int $count): self
    {
        return new self(self::CODE, "The order has {$count} active manufacturing order(s) and cannot be deleted.", ['active_of_count' => $count]);
    }
}
