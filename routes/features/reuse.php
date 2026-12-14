<?php

use App\Http\Controllers\RemadePostController;
use Illuminate\Support\Facades\Route;

Route::resource('projects', RemadePostController::class)
    ->except(['index'])
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');
