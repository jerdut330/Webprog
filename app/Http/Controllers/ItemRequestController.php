<?php

namespace App\Http\Controllers;

use App\Actions\CompleteHandover;
use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Models\Item;
use App\Models\ItemRequest;
use App\Notifications\ExchangeNotice;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

    public function accept(ItemRequest $itemRequest): RedirectResponse
    {
        return $this->change($itemRequest, 'accept', function (ItemRequest $exchange) {
            $exchange->status = RequestStatus::Accepted;
            $exchange->issuePin();
            $exchange->save();

            $item = $exchange->item;
            $item->status = ItemStatus::Reserved;
            $item->save();
            $exchange->requester->notify(new ExchangeNotice($item, 'Request accepted'));

            foreach ($item->requests()->where('status', RequestStatus::Pending)->with('requester')->get() as $other) {
                $this->decline($other->setRelation('item', $item));
            }

            return 'Item reserved. Confirm the handover at pickup.';
        });
    }

    public function reject(ItemRequest $itemRequest): RedirectResponse
    {
        return $this->change($itemRequest, 'reject', function (ItemRequest $exchange) {
            $this->decline($exchange);

            return 'Request rejected.';
        });
    }

    private function decline(ItemRequest $exchange): void
    {
        $exchange->status = RequestStatus::Rejected;
        $exchange->save();
        $exchange->requester->notify(new ExchangeNotice($exchange->item, 'Request rejected'));
    }

    public function withdraw(ItemRequest $itemRequest): RedirectResponse
    {
        return $this->change($itemRequest, 'withdraw', function (ItemRequest $exchange) {
            $exchange->status = RequestStatus::Withdrawn;
            $exchange->save();

            return 'Request withdrawn.';
        });
    }

    public function cancel(Request $request, ItemRequest $itemRequest): RedirectResponse
    {
        return $this->change($itemRequest, 'cancel', function (ItemRequest $exchange) use ($request) {
            $data = $request->validate([
                'reason' => ['required', 'string', Rule::in(array_keys(ItemRequest::CANCELLATION_REASONS))],
            ]);
            $exchange->status = RequestStatus::Cancelled;
            $exchange->cancellation_reason = $data['reason'];
            $exchange->pickup_pin = null;
            $exchange->save();

            $item = $exchange->item;
            $item->status = ItemStatus::Available;
            $item->status = $item->effectiveStatus();
            $item->save();

            $item->owner->notify(new ExchangeNotice($item, 'Reservation cancelled'));
            $exchange->requester->notify(new ExchangeNotice($item, 'Reservation cancelled'));

            return 'Reservation cancelled.';
        });
    }

    public function remind(Request $request, ItemRequest $itemRequest): RedirectResponse
    {
        return $this->change($itemRequest, 'remind', function (ItemRequest $exchange) use ($request) {
            if ($exchange->reminderOnCooldown()) {
                throw ValidationException::withMessages([
                    'reminder' => 'A reminder was already sent. You can send another 24 hours after the last one.',
                ]);
            }

            $exchange->reminded_at = now();
            $exchange->save();

            $item = $exchange->item;
            $recipient = $request->user()->id === $item->owner_id ? $exchange->requester : $item->owner;
            $recipient->notify(new ExchangeNotice($item, 'Handover reminder'));

            return 'Handover reminder sent.';
        });
    }

    public function verify(Request $request, ItemRequest $itemRequest, CompleteHandover $handover): RedirectResponse
    {
        Gate::authorize('verify', $itemRequest);
        $data = $request->validate(['pickup_pin' => ['required', 'string', 'regex:/\A[0-9]{4}\z/']]);

        $handover->handle($request->user(), $itemRequest, $data['pickup_pin']);

        return to_route('items.show', $itemRequest->item_id)->with('status', 'Handover completed.');
    }

    private function change(ItemRequest $request, string $ability, Closure $apply): RedirectResponse
    {
        return $request->withLockedExchange(function (ItemRequest $exchange) use ($ability, $apply) {
            Gate::authorize($ability, $exchange);

            $status = $apply($exchange);

            return ($exchange->item->hidden_at ? to_route('dashboard') : to_route('items.show', $exchange->item))
                ->with('status', $status);
        });
    }
}
