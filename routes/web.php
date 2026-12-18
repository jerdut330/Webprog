<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\GitHubController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemReportController;
use App\Http\Controllers\ItemRequestController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RemadePostController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Accounts
Route::middleware('guest')->group(function () {
    Auth::routes(['logout' => false]);

    // Login with GitHub (Socialite): GitHub sends the student back to the callback.
    Route::get('/auth/github/redirect', [GitHubController::class, 'redirect'])->name('github.redirect');
    Route::get('/auth/github/callback', [GitHubController::class, 'callback'])->name('github.callback');
    Route::get('/auth/github/complete', [GitHubController::class, 'create'])->name('github.complete');
    Route::post('/auth/github/complete', [GitHubController::class, 'store'])->name('github.store');
});

Route::get('/students/{user}', [ProfileController::class, 'show'])->name('profiles.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Catalog
Route::resource('items', ItemController::class)
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');

// Exchange
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/read', [DashboardController::class, 'readNotifications'])->name('notifications.read');
    Route::post('/items/{item}/requests', [ItemRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/{itemRequest}/reject', [ItemRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/requests/{itemRequest}/withdraw', [ItemRequestController::class, 'withdraw'])->name('requests.withdraw');
    Route::post('/requests/{itemRequest}/accept', [ItemRequestController::class, 'accept'])->name('requests.accept');
    Route::post('/requests/{itemRequest}/cancel', [ItemRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('/requests/{itemRequest}/remind', [ItemRequestController::class, 'remind'])->name('requests.remind');
    Route::post('/requests/{itemRequest}/verify', [ItemRequestController::class, 'verify'])->name('requests.verify');
});

// Moderation
Route::post('/items/{item}/reports', [ItemReportController::class, 'store'])
    ->middleware('auth')->name('items.reports.store');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::patch('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::resource('categories', CategoryController::class)->except('show');
});

// Public pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

// Reuse
Route::middleware('auth')->group(function () {
    Route::get('items/{source}/leftovers/create', [ItemController::class, 'createLeftover'])->name('items.leftovers.create');
    Route::post('items/{source}/leftovers', [ItemController::class, 'store'])->name('items.leftovers.store');
});

Route::resource('projects', RemadePostController::class)
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');
