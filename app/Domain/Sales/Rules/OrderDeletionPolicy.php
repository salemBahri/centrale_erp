<?php

declare(strict_types=1);

namespace App\Domain\Sales\Rules;

use App\Domain\Manufacturing\Enums\OfStatus;
use App\Domain\Sales\Exceptions\OrderHasActiveOfs;
use App\Domain\Sales\Exceptions\OrderHasProductionHistory;
use App\Domain\Shared\Exceptions\DomainRuleException;

/**
 * An order cannot be deleted while it has active OFs (CONFIRMED). PROPOSED
 * and applied here: it also cannot be deleted once it has Closed OFs, so
 * production history is never lost. Orders are cancelled, not deleted.
 */
final class OrderDeletionPolicy
{
    /** @param list<OfStatus> $ofStatuses */
    public function assertDeletable(array $ofStatuses): void
    {
        $active = count(array_filter($ofStatuses, static fn (OfStatus $s): bool => $s->isActive()));

        if ($active > 0) {
            throw OrderHasActiveOfs::count($active);
        }

        foreach ($ofStatuses as $status) {
            if ($status === OfStatus::Closed) {
                throw OrderHasProductionHistory::closedOfs();
            }
        }
    }

    /** @param list<OfStatus> $ofStatuses */
    public function canDelete(array $ofStatuses): bool
    {
        try {
            $this->assertDeletable($ofStatuses);
        } catch (DomainRuleException) {
            return false;
        }

        return true;
    }
}
