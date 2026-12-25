<?php

declare(strict_types=1);

namespace App\Domain\Core\Audit;

/**
 * Names of the audited events. Events whose business rule demands a reason
 * cannot be recorded without one (CONFIRMED in the domain rules).
 */
final class AuditEvent
{
    public const CREATED = 'created';
    public const UPDATED = 'updated';
    public const DELETED = 'deleted';

    public const SETTING_CHANGED = 'setting.changed';
    public const STOCK_CORRECTED = 'stock.corrected';
    public const ORDER_CANCELLED_AFTER_START = 'order.cancelled_after_start';
    public const CONSUMPTION_OVERRIDDEN = 'override.consumption';
    public const ADVANCE_PLANNING_OVERRIDDEN = 'override.advance_planning';

    private const REASON_REQUIRED = [
        self::STOCK_CORRECTED,
        self::ORDER_CANCELLED_AFTER_START,
        self::CONSUMPTION_OVERRIDDEN,
        self::ADVANCE_PLANNING_OVERRIDDEN,
    ];

    private function __construct() {}

    public static function requiresReason(string $event): bool
    {
        return in_array($event, self::REASON_REQUIRED, true);
    }
}
