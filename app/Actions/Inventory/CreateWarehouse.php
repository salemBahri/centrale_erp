<?php

namespace App\Actions\Inventory;

use App\Domain\Inventory\Exceptions\InvalidWarehouse;
use App\Domain\Inventory\Warehouses\WarehouseCode;
use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Domain\Inventory\Warehouses\WarehouseName;
use App\Domain\Shared\Permission;
use App\Models\Inventory\Warehouse;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class CreateWarehouse
{
    public function handle(User $actor, string $code, string $name, WarehouseKind $kind): Warehouse
    {
        Gate::forUser($actor)->authorize(Permission::WAREHOUSES_MANAGE);

        $code = WarehouseCode::of($code);
        $name = WarehouseName::of($name);

        if (Warehouse::where('code', $code->value)->exists()) {
            throw InvalidWarehouse::duplicateCode($code->value);
        }

        return Warehouse::create([
            'code' => $code->value,
            'name' => $name->value,
            'kind' => $kind,
            'is_active' => true,
        ]);
    }
}
