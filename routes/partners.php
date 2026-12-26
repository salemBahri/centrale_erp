<?php

use App\Http\Controllers\Core\PartyController;
use Illuminate\Support\Facades\Route;

// Customers and suppliers are two lists with the same screens: one controller, told which list by the route.
Route::middleware('auth')->group(function () {
    foreach (['customer' => 'customers', 'supplier' => 'suppliers'] as $type => $segment) {
        Route::get($segment, [PartyController::class, 'index'])->defaults('type', $type)->name("{$segment}.index");
        Route::get("{$segment}/create", [PartyController::class, 'create'])->defaults('type', $type)->name("{$segment}.create");
        Route::post($segment, [PartyController::class, 'store'])->defaults('type', $type)->name("{$segment}.store");
        Route::get("{$segment}/{party}/edit", [PartyController::class, 'edit'])->defaults('type', $type)->whereNumber('party')->name("{$segment}.edit");
        Route::put("{$segment}/{party}", [PartyController::class, 'update'])->defaults('type', $type)->whereNumber('party')->name("{$segment}.update");
        Route::post("{$segment}/{party}/contacts", [PartyController::class, 'storeContact'])->defaults('type', $type)->whereNumber('party')->name("{$segment}.contacts.store");
        Route::put("{$segment}/{party}/contacts/{contact}", [PartyController::class, 'updateContact'])->defaults('type', $type)->whereNumber(['party', 'contact'])->name("{$segment}.contacts.update");
    }
});
