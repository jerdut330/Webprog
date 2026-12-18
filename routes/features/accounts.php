<?php

use App\Http\Controllers\Auth\GitHubController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Auth::routes(['logout' => false]);

    // Login with GitHub (Socialite): GitHub sends the student back to the callback.
    Route::get('/auth/github/redirect', [GitHubController::class, 'redirect'])->name('github.redirect');
    Route::get('/auth/github/callback', [GitHubController::class, 'callback'])->name('github.callback');
    Route::get('/auth/github/complete', [GitHubController::class, 'create'])->name('github.complete');
    Route::post('/auth/github/complete', [GitHubController::class, 'store']);
});

Route::get('/students/{user}', [ProfileController::class, 'show'])->name('profiles.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
