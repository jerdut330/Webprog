<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::define('moderate', fn (User $user): bool => $user->is_admin && ! $user->is_blocked);

        // The header bell is on every page, so a view composer gives it the unread count
        // instead of running the query inside the Blade view.
        View::composer('exchange.notification-bell', function ($view) {
            $view->with('unread', auth()->check() ? auth()->user()->unreadNotifications()->count() : 0);
        });
    }
}
