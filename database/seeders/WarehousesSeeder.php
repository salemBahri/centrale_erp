<?php

namespace Database\Seeders;

use App\Domain\Inventory\Warehouses\WarehouseKind;
use App\Models\Inventory\Warehouse;
use Illuminate\Database\Seeder;

class WarehousesSeeder extends Seeder
{
    /**
     * Creates the starting warehouse (MAIN, the default receiving warehouse)
     * when it is missing. An existing warehouse is never touched: it may have
     * been renamed, or already hold stock.
     */
    public function run(): void
    {
        Warehouse::firstOrCreate(
            ['code' => 'MAIN'],
            ['name' => 'Dépôt principal', 'kind' => WarehouseKind::Company, 'is_active' => true],
        );
    }
}
