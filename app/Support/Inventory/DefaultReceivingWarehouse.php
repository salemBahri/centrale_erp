<?php

namespace App\Support\Inventory;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Exceptions\SettingMissing;
use App\Domain\Shared\SettingKey;
use App\Models\Inventory\Warehouse;
use App\Support\Settings\DatabaseSettings;

/**
 * The warehouse goods are received into when nobody picks one: the one the
 * setting default_receiving_warehouse names. It must exist, be in use and
 * hold company stock, otherwise the error says why instead of guessing.
 */
final class DefaultReceivingWarehouse
{
    public function __construct(private readonly DatabaseSettings $settings) {}

    public function get(): Warehouse
    {
        $code = $this->settings->getString(SettingKey::DEFAULT_RECEIVING_WAREHOUSE)
            ?? throw SettingMissing::for(SettingKey::DEFAULT_RECEIVING_WAREHOUSE);

        $warehouse = Warehouse::where('code', $code)->first() ?? throw InvalidWarehouse::defaultMissing($code);

        if (!$warehouse->is_active) {
            throw InvalidWarehouse::defaultInactive($code);
        }

        if ($warehouse->kind !== WarehouseKind::Company) {
            throw InvalidWarehouse::defaultWrongKind($code, $warehouse->kind->value);
        }

        return $warehouse;
    }
}
