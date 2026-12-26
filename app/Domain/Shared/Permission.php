<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Permission names used by the domain rules. Which ROLE holds which
 * permission is decided later (spatie mapping), never in the domain.
 */
final class Permission
{
    public const QUOTE_MANAGE = 'quote.manage';
    public const QUOTE_ACCEPT = 'quote.accept';

    public const ORDER_CANCEL = 'order.cancel';
    public const ORDER_CANCEL_AFTER_START = 'order.cancel_after_start';
    public const ORDER_DELIVER = 'order.deliver';

    public const ADVANCE_PLANNING_OVERRIDE = 'advance_planning.override';
    public const BOM_APPROVE = 'bom.approve';

    public const SETTINGS_MANAGE = 'settings.manage';
    public const USERS_MANAGE = 'users.manage';
    public const UNITS_VIEW = 'units.view';
    public const UNITS_MANAGE = 'units.manage';
    public const ITEMS_VIEW = 'items.view';
    public const ITEMS_MANAGE = 'items.manage';
    public const WAREHOUSES_VIEW = 'warehouses.view';
    public const WAREHOUSES_MANAGE = 'warehouses.manage';
    public const WORKSHOP_VIEW = 'workshop.view';
    public const WORKSHOP_MANAGE = 'workshop.manage';
    public const EMPLOYEES_VIEW = 'employees.view';
    public const EMPLOYEES_MANAGE = 'employees.manage';
    public const CUSTOMERS_VIEW = 'customers.view';
    public const CUSTOMERS_MANAGE = 'customers.manage';
    public const SUPPLIERS_VIEW = 'suppliers.view';
    public const SUPPLIERS_MANAGE = 'suppliers.manage';
    public const COSTS_VIEW = 'costs.view';
    public const STOCK_CORRECT = 'stock.correct';
    public const OVERRIDES_CONSUMPTION = 'overrides.consumption';

    public const OF_PLAN = 'of.plan';
    public const OF_CLOSE = 'of.close';
    public const OF_CANCEL = 'of.cancel';

    public const WORKORDER_OPERATE = 'workorder.operate';
    public const WORKORDER_UNBLOCK = 'workorder.unblock';

    public const NC_OPEN = 'nc.open';
    public const NC_INVESTIGATE = 'nc.investigate';
    public const NC_RESOLVE = 'nc.resolve';
    public const NC_CLOSE = 'nc.close';

    public const PO_MANAGE = 'po.manage';
    public const RECEIPT_RECORD = 'receipt.record';

    private function __construct() {}
}
