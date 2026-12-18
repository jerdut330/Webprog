<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemRequest;
use App\Models\RemadePost;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // GET /dashboard: my items, my requests, requests on my items, points and projects.
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $items = Item::visible()->with('material.category')->whereBelongsTo($user, 'owner')->latest()->get();

        // Collection methods on the items already loaded above, so no extra query:
        // one row per material family with how many listings and how many kg.
        $families = $items
            ->groupBy(fn (Item $item) => $item->material->category->name)
            ->map(fn ($group, $family) => [
                'family' => $family,
                'count' => $group->count(),
                'kg' => $group->sum(fn (Item $item) => $item->reported_weight ?? $item->estimated_weight),
            ])
            ->sortByDesc('kg')
            ->values();

        return view('exchange.dashboard', [
            'items' => $items,
            'families' => $families,
            'outgoing' => ItemRequest::forDashboard()->whereBelongsTo($user, 'requester')->get(),
            'incoming' => ItemRequest::forDashboard()->whereHas('item', fn ($items) => $items->whereBelongsTo($user, 'owner'))->get(),
            'points' => $user->pointEntries()->sum('points'),
            'receivedItems' => Item::visible()->receivedBy($user)->latest('given_at')->get(),
            'remadeProjects' => RemadePost::whereBelongsTo($user, 'author')->latest()->get(),
        ]);
    }

    // GET /notifications
    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);
        $items = Item::visible()->whereKey($notifications->pluck('data.item_id'))->get()->keyBy('id');
        $hasUnread = $request->user()->unreadNotifications()->exists();

        return view('exchange.notifications', [
            'notifications' => $notifications,
            'items' => $items,
            'hasUnread' => $hasUnread,
        ]);
    }

    // POST /notifications/read: mark all as read.
    public function readNotifications(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }
}
