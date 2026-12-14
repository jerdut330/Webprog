<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\RemadePost;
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
            'receivedItems' => Item::visible()->receivedBy($user)->latest('given_at')->get(),
            'remadeProjects' => RemadePost::whereBelongsTo($user, 'author')->latest()->get(),
        ]);
    }
}
