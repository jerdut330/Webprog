<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Alias 'admin' (bootstrap/app.php). Use after 'auth': ->middleware(['auth', 'admin']).
class CekAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Same rule as the 'moderate' gate the menu uses: an admin who is not blocked.
        if (Auth::user()->cannot('moderate')) {
            abort(403);
        }

        return $next($request);
    }
}
