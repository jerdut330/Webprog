<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LeaderboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard.index');
Route::get('/language/{locale}', LanguageController::class)
    ->whereIn('locale', array_keys(config('offcut.locales')))
    ->name('language.switch');
