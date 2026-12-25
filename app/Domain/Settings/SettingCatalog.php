<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Sales\Enums\AdvancePlanningPolicy;
use App\Domain\Shared\SettingKey;

/**
 * The settings that exist, with their defaults. This is the single source
 * for the seeder and for validation on write.
 *
 * overconsumption_policy: the default (override_with_permission) is
 * PROPOSED and still to be confirmed; it can be changed by an administrator.
 */
final class SettingCatalog
{
    private function __construct() {}

    /** @return list<SettingDefinition> */
    public static function all(): array
    {
        return [
            new SettingDefinition(
                SettingKey::OVERCONSUMPTION_PERCENT,
                'production',
                SettingType::Decimal,
                '10',
                [],
                '0',
            ),
            new SettingDefinition(
                SettingKey::OVERCONSUMPTION_POLICY,
                'production',
                SettingType::Choice,
                OverconsumptionPolicy::OverrideWithPermission->value,
                array_map(static fn (OverconsumptionPolicy $p): string => $p->value, OverconsumptionPolicy::cases()),
            ),
            new SettingDefinition(
                SettingKey::ADVANCE_REQUIRED_FOR_PLANNING,
                'sales',
                SettingType::Choice,
                AdvancePlanningPolicy::Warn->value,
                array_map(static fn (AdvancePlanningPolicy $p): string => $p->value, AdvancePlanningPolicy::cases()),
            ),
        ];
    }

    public static function find(string $key): ?SettingDefinition
    {
        foreach (self::all() as $definition) {
            if ($definition->key === $key) {
                return $definition;
            }
        }

        return null;
    }
}
