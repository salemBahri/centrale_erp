<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Manufacturing\Enums\BomVersionStatus;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class BomVersionImmutable extends DomainRuleException
{
    public const CODE = 'BOM_VERSION_IMMUTABLE';

    public static function for(BomVersionStatus $status): self
    {
        return new self(
            self::CODE,
            "A {$status->value} BOM version cannot be edited; create a new version instead.",
            ['status' => $status->value],
        );
    }
}
