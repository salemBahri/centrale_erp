<?php

declare(strict_types=1);

namespace App\Domain\Manufacturing\Rules;

use App\Domain\Manufacturing\Enums\ClosureBlocker;
use App\Domain\Manufacturing\Enums\OfStatus;

/**
 * An OF closes only from Completed, with no open non-conformity and a
 * passed packaging check. An OF that is already Closed is an idempotent
 * no-op, never an error and never a second closure.
 */
final class OfClosureGuard
{
    public function evaluate(OfClosureInput $of): ClosureDecision
    {
        if ($of->status === OfStatus::Closed) {
            return new ClosureDecision(true, []);
        }

        $blockers = [];

        if ($of->status === OfStatus::Cancelled) {
            $blockers[] = ClosureBlocker::OfCancelled;
        } elseif ($of->status !== OfStatus::Completed) {
            $blockers[] = ClosureBlocker::NotCompleted;
        }

        if ($of->hasOpenNonConformity) {
            $blockers[] = ClosureBlocker::OpenNonConformity;
        }

        if (!$of->packagingCheckPassed) {
            $blockers[] = ClosureBlocker::PackagingCheckNotPassed;
        }

        return new ClosureDecision(false, $blockers);
    }
}
