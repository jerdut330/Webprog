<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('exchange.dashboard', [
            'items' => Item::visible()->whereBelongsTo($user, 'owner')->latest()->get(),
            'points' => $user->pointEntries()->sum('points'),
        ]);
    }
}
