<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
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
