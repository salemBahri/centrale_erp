<?php

use App\Http\Controllers\Core\DepartmentController;
use App\Http\Controllers\Core\WorkCenterController;
use App\Http\Controllers\Core\EmployeeController;
use App\Http\Controllers\Core\OperationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('workshop')->name('workshop.')->group(function () {
    Route::resource('departments', DepartmentController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('work-centers', WorkCenterController::class)
        ->parameters(['work-centers' => 'workCenter'])
        ->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('operations', OperationController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::resource('employees', EmployeeController::class)->only(['index', 'create', 'store', 'edit', 'update']);
});
