<?php

namespace App\Actions;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Models\ItemRequest;
use App\Models\PointEntry;
use App\Models\User;
use App\Notifications\ExchangeNotice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class CompleteHandover
{
    public function handle(User $owner, ItemRequest $request, string $pin): void
    {
        $failure = $request->withLockedExchange(function (ItemRequest $exchange) use ($owner, $pin): ?Throwable {
            Gate::forUser($owner)->authorize('verify', $exchange);

            $now = now();
            if ($exchange->pin_locked_until?->isAfter($now)) {
                return new TooManyRequestsHttpException(
                    (int) ceil($now->diffInSeconds($exchange->pin_locked_until)),
                    'Too many incorrect Pickup PIN attempts. Try again in a few minutes.',
                );
            }

            if ($exchange->pickup_pin === null || ! hash_equals($exchange->pickup_pin, $pin)) {
                $exchange->pin_failed_attempts = $exchange->pin_locked_until ? 1 : $exchange->pin_failed_attempts + 1;
                $exchange->pin_locked_until = $exchange->pin_failed_attempts >= 5 ? $now->addMinutes(10) : null;
                $exchange->save();

                return ValidationException::withMessages(['pickup_pin' => __('The Pickup PIN is incorrect.')]);
            }

            $exchange->status = RequestStatus::Completed;
            $exchange->pickup_pin = null;
            $exchange->pin_failed_attempts = 0;
            $exchange->pin_locked_until = null;
            $exchange->save();

            $item = $exchange->item;
            $item->status = ItemStatus::Given;
            $item->receiver_id = $exchange->requester_id;
            $item->given_at = now();
            $item->save();

            PointEntry::create([
                'item_id' => $item->id, 'user_id' => $item->owner_id, 'reason' => 'verified_giveaway', 'points' => 10,
            ]);
            PointEntry::create([
                'item_id' => $item->id, 'user_id' => $item->receiver_id, 'reason' => 'verified_receipt', 'points' => 3,
            ]);
            if ($item->source_item_id === null) {
                PointEntry::create([
                    'item_id' => $item->id, 'user_id' => $item->owner_id, 'reason' => 'original_weight_bonus',
                    'points' => (int) round(5 * $item->estimated_weight),
                ]);
            }

            $owner->notify(new ExchangeNotice($item, 'Handover completed'));
            $exchange->requester->notify(new ExchangeNotice($item, 'Handover completed'));

            return null;
        });

        // Persist failed attempts before reporting the validation error.
        if ($failure) {
            throw $failure;
        }
    }
}
