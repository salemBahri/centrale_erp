<?php

declare(strict_types=1);

namespace App\Domain\Shared;

final class SettingKey
{
    public const OVERCONSUMPTION_PERCENT = 'overconsumption_percent';
    public const OVERCONSUMPTION_POLICY = 'overconsumption_policy';
    public const ADVANCE_REQUIRED_FOR_PLANNING = 'advance_required_for_planning';
    public const ITEM_CODE_WIDTH = 'item_code_width';
    public const DEFAULT_RECEIVING_WAREHOUSE = 'default_receiving_warehouse';
    public const PARTY_CODE_WIDTH = 'party_code_width';
    public const CUSTOMER_CODE_PREFIX = 'customer_code_prefix';
    public const SUPPLIER_CODE_PREFIX = 'supplier_code_prefix';
    public const EMPLOYEE_CODE_PREFIX = 'employee_code_prefix';

    private function __construct() {}
}
