<?php

use App\Http\Controllers\RemadePostController;
use Illuminate\Support\Facades\Route;

Route::resource('projects', RemadePostController::class)
    ->only(['create', 'store', 'show'])
    ->middlewareFor(['create', 'store'], 'auth');
