<?php

use App\Http\Controllers\ItemController;
use App\Http\Controllers\RemadePostController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('items/{source}/leftovers/create', [ItemController::class, 'createLeftover'])->name('items.leftovers.create');
    Route::post('items/{source}/leftovers', [ItemController::class, 'store'])->name('items.leftovers.store');
});

Route::resource('projects', RemadePostController::class)
    ->except(['index'])
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');
