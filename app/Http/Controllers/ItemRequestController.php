<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Notifications\ExchangeNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ItemRequestController extends Controller
{
    public function store(Request $request, Item $item): RedirectResponse
    {
        return DB::transaction(function () use ($request, $item) {
            $item = Item::visible()->lockForUpdate()->findOrFail($item->id);
            Gate::authorize('request', $item);

            $data = $request->validate([
                'message' => ['required', 'string', 'min:10', 'max:500'],
                'quantity' => ['prohibited'],
            ], ['quantity.prohibited' => 'You must request the whole item.']);

            $item->requests()->create([
                'requester_id' => $request->user()->id,
                'message' => $data['message'],
            ]);
            $item->owner->notify(new ExchangeNotice($item, 'New request'));

            return to_route('items.show', $item)->with('status', 'Request sent.');
        });
    }
}
