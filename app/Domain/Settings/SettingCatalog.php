<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Core\Parties\PartyCodeFormat;
use App\Domain\Core\Parties\PartyType;
use App\Domain\Inventory\Enums\OverconsumptionPolicy;
use App\Domain\Inventory\Items\ItemCodeFormat;
use App\Domain\Inventory\Items\ItemType;
use App\Domain\Inventory\Warehouses\WarehouseCode;
use App\Domain\Sales\Enums\AdvancePlanningPolicy;
use App\Domain\Shared\SettingKey;

/**
 * The settings that exist, with their defaults. This is the single source
 * for the seeder and for validation on write.
 *
 * overconsumption_policy: the default is override_with_permission (confirmed).
 */
final class SettingCatalog
{
    private function __construct() {}

    /** @return list<SettingDefinition> */
    public static function all(): array
    {
        $definitions = [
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
            new SettingDefinition(
                SettingKey::ITEM_CODE_WIDTH,
                'inventory',
                SettingType::Integer,
                '5',
                [],
                (string) ItemCodeFormat::MIN_WIDTH,
                (string) ItemCodeFormat::MAX_WIDTH,
            ),
            new SettingDefinition(
                SettingKey::DEFAULT_RECEIVING_WAREHOUSE,
                'inventory',
                SettingType::Text,
                'MAIN',
                [],
                null,
                null,
                WarehouseCode::PATTERN,
                true,
            ),
            new SettingDefinition(
                SettingKey::PARTY_CODE_WIDTH,
                'core',
                SettingType::Integer,
                '5',
                [],
                (string) PartyCodeFormat::MIN_WIDTH,
                (string) PartyCodeFormat::MAX_WIDTH,
            ),
        ];

        foreach (PartyType::cases() as $type) {
            $definitions[] = new SettingDefinition(
                $type->prefixSettingKey(),
                'core',
                SettingType::Text,
                $type->defaultPrefix(),
                [],
                null,
                null,
                PartyCodeFormat::PREFIX_PATTERN,
                true,
            );
        }

        foreach (ItemType::cases() as $type) {
            $definitions[] = new SettingDefinition(
                ItemCodeFormat::prefixSettingKey($type),
                'inventory',
                SettingType::Text,
                $type->defaultPrefix(),
                [],
                null,
                null,
                ItemCodeFormat::PREFIX_PATTERN,
                true,
            );
        }

        $definitions[] = new SettingDefinition(
            SettingKey::EMPLOYEE_CODE_PREFIX,
            'core',
            SettingType::Text,
            'EMP',
            [],
            null,
            null,
            PartyCodeFormat::PREFIX_PATTERN,
            true,
        );

        return $definitions;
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
