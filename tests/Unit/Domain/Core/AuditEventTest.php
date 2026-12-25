<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Core;

use App\Domain\Core\Audit\AuditEvent;
use PHPUnit\Framework\TestCase;

final class AuditEventTest extends TestCase
{
    public function test_events_with_a_mandatory_reason(): void
    {
        foreach ([
            AuditEvent::STOCK_CORRECTED,
            AuditEvent::ORDER_CANCELLED_AFTER_START,
            AuditEvent::CONSUMPTION_OVERRIDDEN,
            AuditEvent::ADVANCE_PLANNING_OVERRIDDEN,
        ] as $event) {
            $this->assertTrue(AuditEvent::requiresReason($event), $event);
        }
    }

    public function test_other_events_do_not_need_a_reason(): void
    {
        foreach ([AuditEvent::CREATED, AuditEvent::UPDATED, AuditEvent::DELETED, AuditEvent::SETTING_CHANGED, 'anything.else'] as $event) {
            $this->assertFalse(AuditEvent::requiresReason($event), $event);
        }
    }

    public function test_event_names_are_unique(): void
    {
        $names = [
            AuditEvent::CREATED,
            AuditEvent::UPDATED,
            AuditEvent::DELETED,
            AuditEvent::SETTING_CHANGED,
            AuditEvent::STOCK_CORRECTED,
            AuditEvent::ORDER_CANCELLED_AFTER_START,
            AuditEvent::CONSUMPTION_OVERRIDDEN,
            AuditEvent::ADVANCE_PLANNING_OVERRIDDEN,
        ];

        $this->assertSame($names, array_values(array_unique($names)));
    }
}
