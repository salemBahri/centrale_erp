<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Shared\Exceptions\DomainRuleException;

final class InvalidReceiptLine extends DomainRuleException
{
    public const CODE = 'INVALID_RECEIPT_LINE';

    public static function because(string $why): self
    {
        return new self(self::CODE, "Invalid receipt line: {$why}.", ['why' => $why]);
    }
}
