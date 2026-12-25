<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Manufacturing\Enums\ClosureBlocker;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class OfClosureBlocked extends DomainRuleException
{
    public const CODE = 'OF_CLOSURE_BLOCKED';

    /** @param list<ClosureBlocker> $blockers */
    public static function because(array $blockers): self
    {
        $codes = implode(',', array_map(static fn (ClosureBlocker $b): string => $b->value, $blockers));

        return new self(self::CODE, "The OF cannot be closed: {$codes}.", ['blockers' => $codes]);
    }
}
