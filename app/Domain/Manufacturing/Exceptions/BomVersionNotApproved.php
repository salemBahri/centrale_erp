<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Manufacturing\Enums\BomVersionStatus;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class BomVersionNotApproved extends DomainRuleException
{
    public const CODE = 'BOM_VERSION_NOT_APPROVED';

    public static function for(int $versionId, BomVersionStatus $status): self
    {
        return new self(
            self::CODE,
            "BOM version {$versionId} is {$status->value}; only an approved version can be used for planning.",
            ['version_id' => $versionId, 'status' => $status->value],
        );
    }
}
