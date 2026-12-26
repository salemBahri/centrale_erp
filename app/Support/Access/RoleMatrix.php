<?php

declare(strict_types=1);

namespace App\Support\Access;

use App\Domain\Shared\Permission as P;

/**
 * Which role holds which permission. This is the ONE place where role names
 * are written: business code asks for permissions, never for roles.
 */
final class RoleMatrix
{
    public const ADMINISTRATION = 'administration';

    public const SALES = 'sales';

    public const STOCK_MANAGER = 'stock_manager';

    public const PRODUCTION_MANAGER = 'production_manager';

    public const WORKSHOP_SUPERVISOR = 'workshop_supervisor';

    public const ACCOUNTING = 'accounting';

    /** Reference data every staff role may look at. */
    private const REFERENCE_DATA = [P::ITEMS_VIEW, P::UNITS_VIEW, P::WAREHOUSES_VIEW, P::WORKSHOP_VIEW];

    /** @return array<string, list<string>> role => permissions */
    public static function all(): array
    {
        return [
            self::ADMINISTRATION => [
                ...self::REFERENCE_DATA,
                P::QUOTE_MANAGE,
                P::QUOTE_ACCEPT,
                P::ORDER_CANCEL,
                P::ORDER_CANCEL_AFTER_START,
                P::ORDER_DELIVER,
                P::ADVANCE_PLANNING_OVERRIDE,
                P::BOM_APPROVE,
                P::SETTINGS_MANAGE,
                P::WORKSHOP_MANAGE,
                P::USERS_MANAGE,
                P::EMPLOYEES_VIEW,
                P::EMPLOYEES_MANAGE,
                P::ITEMS_MANAGE,
                P::UNITS_MANAGE,
                P::WAREHOUSES_MANAGE,
                P::CUSTOMERS_VIEW,
                P::CUSTOMERS_MANAGE,
                P::SUPPLIERS_VIEW,
                P::SUPPLIERS_MANAGE,
                P::PO_MANAGE,
                P::COSTS_VIEW,
                P::NC_OPEN,
            ],
            self::SALES => [
                ...self::REFERENCE_DATA,
                P::QUOTE_MANAGE,
                P::QUOTE_ACCEPT,
                P::ORDER_CANCEL,
                P::ORDER_DELIVER,
                P::CUSTOMERS_VIEW,
                P::CUSTOMERS_MANAGE,
            ],
            self::STOCK_MANAGER => [
                ...self::REFERENCE_DATA,
                P::ORDER_DELIVER,
                P::ITEMS_MANAGE,
                P::UNITS_MANAGE,
                P::WAREHOUSES_MANAGE,
                P::SUPPLIERS_VIEW,
                P::SUPPLIERS_MANAGE,
                P::PO_MANAGE,
                P::RECEIPT_RECORD,
                P::STOCK_CORRECT,
                P::OVERRIDES_CONSUMPTION,
                P::NC_OPEN,
            ],
            self::PRODUCTION_MANAGER => [
                ...self::REFERENCE_DATA,
                P::ADVANCE_PLANNING_OVERRIDE,
                P::BOM_APPROVE,
                P::WORKSHOP_MANAGE,
                P::EMPLOYEES_VIEW,
                P::OF_PLAN,
                P::OF_CLOSE,
                P::OF_CANCEL,
                P::WORKORDER_OPERATE,
                P::WORKORDER_UNBLOCK,
                P::NC_OPEN,
                P::NC_INVESTIGATE,
                P::NC_RESOLVE,
                P::NC_CLOSE,
            ],
            self::WORKSHOP_SUPERVISOR => [
                ...self::REFERENCE_DATA,
                P::WORKORDER_OPERATE,
                P::WORKORDER_UNBLOCK,
                P::NC_OPEN,
            ],
            self::ACCOUNTING => [
                ...self::REFERENCE_DATA,
                P::COSTS_VIEW,
                P::CUSTOMERS_VIEW,
                P::SUPPLIERS_VIEW,
            ],
        ];
    }

    /** @return list<string> */
    public static function roles(): array
    {
        return array_keys(self::all());
    }

    /** @return list<string> the roles that hold a permission */
    public static function holding(string $permission): array
    {
        return array_keys(array_filter(
            self::all(),
            static fn (array $permissions): bool => in_array($permission, $permissions, true),
        ));
    }
}
