<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ItemReportController;
use Illuminate\Support\Facades\Route;

Route::post('/items/{item}/reports', [ItemReportController::class, 'store'])
    ->middleware('auth')->name('items.reports.store');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:moderate'])->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::patch('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::resource('categories', CategoryController::class)->except('show');
});
