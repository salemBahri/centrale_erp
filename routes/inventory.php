<?php

use App\Http\Controllers\Core\UnitController;
use App\Http\Controllers\Inventory\ItemController;
use App\Http\Controllers\Inventory\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('inventory')->name('inventory.')->group(function () {
    Route::resource('items', ItemController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('units', UnitController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('warehouses', WarehouseController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('warehouses/{warehouse}/default', [WarehouseController::class, 'setDefault'])->name('warehouses.default');
});
