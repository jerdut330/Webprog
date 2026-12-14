<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\RemadePost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $requests = ItemRequest::with(['item.owner', 'requester'])->latest('id')
            ->where(fn ($requests) => $requests->active()->orWhereHas('item', fn ($items) => $items->visible()));

        return view('exchange.dashboard', [
            'items' => Item::visible()->whereBelongsTo($user, 'owner')->latest()->get(),
            'outgoing' => (clone $requests)->whereBelongsTo($user, 'requester')->get(),
            'incoming' => $requests->whereHas('item', fn ($items) => $items->whereBelongsTo($user, 'owner'))->get(),
            'points' => $user->pointEntries()->sum('points'),
            'receivedItems' => Item::visible()->receivedBy($user)->latest('given_at')->get(),
            'remadeProjects' => RemadePost::whereBelongsTo($user, 'author')->latest()->get(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);
        $items = Item::visible()->whereKey($notifications->pluck('data.item_id'))->get()->keyBy('id');
        $hasUnread = $request->user()->unreadNotifications()->exists();

        return view('exchange.notifications', compact('notifications', 'items', 'hasUnread'));
    }

    public function readNotifications(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return to_route('notifications.index');
    }
}
