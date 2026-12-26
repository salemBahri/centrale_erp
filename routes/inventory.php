<?php

use App\Http\Controllers\Core\UnitController;
use App\Http\Controllers\Inventory\ItemController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('inventory')->name('inventory.')->group(function () {
    Route::resource('items', ItemController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('units', UnitController::class)->only(['index', 'create', 'store', 'edit', 'update']);
});
