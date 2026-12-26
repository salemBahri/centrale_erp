<?php

namespace App\Actions\Inventory;

use App\Actions\Settings\ChangeSetting;
use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Shared\Permission;
use App\Domain\Shared\SettingKey;
use App\Models\Inventory\Warehouse;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Chooses the warehouse goods are received into when nobody picks one.
 * It must be in use and hold the company's own stock. The change goes
 * through the settings, so it is recorded with who made it and the old and
 * new value.
 */
final class SetDefaultReceivingWarehouse
{
    public function __construct(private readonly ChangeSetting $changeSetting) {}

    public function handle(User $actor, Warehouse $warehouse): Warehouse
    {
        Gate::forUser($actor)->authorize(Permission::WAREHOUSES_MANAGE);

        if (!$warehouse->is_active) {
            throw InvalidWarehouse::defaultInactive($warehouse->code);
        }

        if ($warehouse->kind !== WarehouseKind::Company) {
            throw InvalidWarehouse::defaultWrongKind($warehouse->code, $warehouse->kind->value);
        }

        $this->changeSetting->handle($actor, SettingKey::DEFAULT_RECEIVING_WAREHOUSE, $warehouse->code);

        return $warehouse;
    }
}
