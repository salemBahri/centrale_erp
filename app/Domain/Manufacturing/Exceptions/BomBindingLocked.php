<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Exceptions;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Shared\Exceptions\DomainRuleException;

final class BomBindingLocked extends DomainRuleException
{
    public const CODE = 'BOM_BINDING_LOCKED';

    public static function forOf(OfStatus $status, ?int $boundVersionId, int $requestedVersionId): self
    {
        $bound = $boundVersionId === null ? 'none' : (string) $boundVersionId;

        return new self(
            self::CODE,
            "An OF in status {$status->value} keeps its planned BOM version ({$bound}); version {$requestedVersionId} cannot replace it.",
            ['status' => $status->value, 'bound' => $bound, 'requested' => $requestedVersionId],
        );
    }
}
