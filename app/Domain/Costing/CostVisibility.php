<?php

declare(strict_types=1);

namespace App\Domain\Costing;

use App\Domain\Shared\Exceptions\PermissionDenied;
use App\Domain\Shared\Permission;

/**
 * Costs and margins are visible only to holders of costs.view (management
 * and accounting). The application must remove these fields from the
 * response itself; hiding them in the interface is not enough.
 */
final class CostVisibility
{
    /** @param list<string> $permissions */
    public static function canView(array $permissions): bool
    {
        return in_array(Permission::COSTS_VIEW, $permissions, true);
    }

    /** @param list<string> $permissions */
    public static function assertCanView(array $permissions): void
    {
        if (!self::canView($permissions)) {
            throw PermissionDenied::forAction('view_costs', Permission::COSTS_VIEW);
        }
    }
}
