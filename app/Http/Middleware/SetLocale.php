<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows every page in the language the visitor picked with the EN / ID switch.
 * The choice is kept in the session; without one, APP_LOCALE from .env is used.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (array_key_exists($locale, config('offcut.locales'))) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
