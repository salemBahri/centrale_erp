<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Manufacturing\Enums\BomVersionStatus;
use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Manufacturing\Exceptions\BomBindingLocked;
use App\Domain\Manufacturing\Exceptions\BomVersionImmutable;
use App\Domain\Manufacturing\Exceptions\BomVersionNotApproved;

/**
 * Approved versions are frozen; a change creates a new version. An OF may
 * choose its approved version until it is planned; from Planned onward it
 * keeps exactly that version, even if the version is archived later.
 */
final class BomVersionRules
{
    public static function assertEditable(BomVersionStatus $status): void
    {
        if (!$status->isEditable()) {
            throw BomVersionImmutable::for($status);
        }
    }

    /** @param list<int> $existingVersionNumbers */
    public static function nextVersionNumber(array $existingVersionNumbers): int
    {
        return $existingVersionNumbers === [] ? 1 : max($existingVersionNumbers) + 1;
    }

    /** Returns the version id the OF must store. */
    public static function versionForOf(
        OfStatus $ofStatus,
        ?int $boundVersionId,
        int $requestedVersionId,
        BomVersionStatus $requestedStatus,
    ): int {
        $selectable = $ofStatus === OfStatus::Draft || $ofStatus === OfStatus::Confirmed;

        if (!$selectable) {
            if ($boundVersionId !== $requestedVersionId) {
                throw BomBindingLocked::forOf($ofStatus, $boundVersionId, $requestedVersionId);
            }

            return $requestedVersionId;
        }

        if (!$requestedStatus->isUsableForPlanning()) {
            throw BomVersionNotApproved::for($requestedVersionId, $requestedStatus);
        }

        return $requestedVersionId;
    }
}
