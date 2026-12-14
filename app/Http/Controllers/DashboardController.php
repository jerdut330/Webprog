<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('exchange.dashboard', [
            'items' => Item::visible()->whereBelongsTo($user, 'owner')->latest()->get(),
            'outgoing' => ItemRequest::with(['item.owner', 'requester'])
                ->whereBelongsTo($user, 'requester')->whereHas('item', fn ($query) => $query->visible())
                ->latest('id')->get(),
            'incoming' => ItemRequest::with(['item.owner', 'requester'])
                ->whereHas('item', fn ($query) => $query->visible()->whereBelongsTo($user, 'owner'))
                ->latest('id')->get(),
            'points' => $user->pointEntries()->sum('points'),
        ]);
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);
        $items = Item::visible()->whereKey($notifications->pluck('data.item_id'))->get()->keyBy('id');

        return view('exchange.notifications', compact('notifications', 'items'));
    }
}
