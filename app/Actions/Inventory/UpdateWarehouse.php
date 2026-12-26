<?php

namespace App\Actions\Inventory;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseName;
use App\Domain\Shared\Permission;
use App\Domain\Shared\SettingKey;
use App\Models\Inventory\Warehouse;
use App\Models\User;
use App\Support\Settings\DatabaseSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Renames a warehouse or switches it on and off. The code and the kind never
 * change here. The default receiving warehouse cannot be deactivated.
 */
final class UpdateWarehouse
{
    public function __construct(private readonly DatabaseSettings $settings) {}

    public function handle(User $actor, Warehouse $warehouse, string $name, bool $isActive): Warehouse
    {
        Gate::forUser($actor)->authorize(Permission::WAREHOUSES_MANAGE);

        $name = WarehouseName::of($name);

        if (!$isActive && $warehouse->code === $this->settings->getString(SettingKey::DEFAULT_RECEIVING_WAREHOUSE)) {
            throw InvalidWarehouse::cannotDeactivateDefault($warehouse->code);
        }

        return DB::transaction(function () use ($warehouse, $name, $isActive): Warehouse {
            $locked = Warehouse::query()->whereKey($warehouse->getKey())->lockForUpdate()->firstOrFail();

            $locked->fill(['name' => $name->value, 'is_active' => $isActive])->save();

            return $locked;
        });
    }
}
