<?php

namespace App\Http\Controllers;

use App\Actions\CompleteHandover;
use App\Models\Item;
use App\Models\ItemRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemRequestController extends Controller
{
    // POST /items/{item}/requests: a student asks for an item.
    public function store(Request $request, Item $item)
    {
        Gate::authorize('request', $item);

        $validateData = $request->validate([
            'message' => 'required|string|min:10|max:500',
            'quantity' => 'prohibited',
        ], [
            'quantity.prohibited' => 'You must request the whole item.',
        ]);

        $item->sendRequest($request->user(), $validateData['message']);

        return redirect()->route('items.show', $item)->with('status', __('Request sent.'));
    }

    // POST /requests/{itemRequest}/accept: the owner says yes.
    public function accept(ItemRequest $itemRequest)
    {
        Gate::authorize('accept', $itemRequest);

        $itemRequest->accept();

        return $this->backToItem($itemRequest, __('Item reserved. Confirm the handover at pickup.'));
    }

    // POST /requests/{itemRequest}/reject: the owner says no.
    public function reject(ItemRequest $itemRequest)
    {
        Gate::authorize('reject', $itemRequest);

        $itemRequest->reject();

        return $this->backToItem($itemRequest, __('Request rejected.'));
    }

    // POST /requests/{itemRequest}/withdraw: the requester takes the request back.
    public function withdraw(ItemRequest $itemRequest)
    {
        Gate::authorize('withdraw', $itemRequest);

        $itemRequest->withdraw();

        return $this->backToItem($itemRequest, __('Request withdrawn.'));
    }

    // POST /requests/{itemRequest}/cancel: cancel an accepted reservation.
    public function cancel(Request $request, ItemRequest $itemRequest)
    {
        Gate::authorize('cancel', $itemRequest);

        $validateData = $request->validate([
            'reason' => ['required', 'string', Rule::in(array_keys(ItemRequest::CANCELLATION_REASONS))],
        ]);

        $itemRequest->cancel($validateData['reason']);

        return $this->backToItem($itemRequest, __('Reservation cancelled.'));
    }

    // POST /requests/{itemRequest}/remind: nudge the other person about pickup.
    public function remind(Request $request, ItemRequest $itemRequest)
    {
        Gate::authorize('remind', $itemRequest);

        $itemRequest->sendReminder($request->user());

        return $this->backToItem($itemRequest, __('Handover reminder sent.'));
    }

    // POST /requests/{itemRequest}/verify: the owner types the pickup PIN to mark the item as given.
    public function verify(Request $request, ItemRequest $itemRequest, CompleteHandover $handover)
    {
        Gate::authorize('verify', $itemRequest);

        $validateData = $request->validate([
            'pickup_pin' => ['required', 'string', 'regex:/\A[0-9]{4}\z/'],
        ]);

        $handover->handle($request->user(), $itemRequest, $validateData['pickup_pin']);

        return redirect()->route('items.show', $itemRequest->item_id)->with('status', __('Handover completed.'));
    }

    // Go back to the item page, or to the dashboard if an admin has hidden the item.
    private function backToItem(ItemRequest $itemRequest, string $message)
    {
        $item = $itemRequest->item()->first();

        if ($item->hidden_at) {
            return redirect()->route('dashboard')->with('status', $message);
        }

        return redirect()->route('items.show', $item)->with('status', $message);
    }
}
