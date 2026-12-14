<?php

namespace App\Policies;

use App\Enums\ItemStatus;
use App\Enums\RequestStatus;
use App\Models\ItemRequest;
use App\Models\User;

class ItemRequestPolicy
{
    public function withdraw(User $user, ItemRequest $request): bool
    {
        return $user->id === $request->requester_id && $request->status === RequestStatus::Pending;
    }

    public function reject(User $user, ItemRequest $request): bool
    {
        return $user->id === $request->item->owner_id && $request->status === RequestStatus::Pending;
    }

    public function accept(User $user, ItemRequest $request): bool
    {
        return ! $request->item->hidden_at && $this->reject($user, $request)
            && $request->item->effectiveStatus() === ItemStatus::Available
            && ! $request->requester->is_blocked;
    }

    public function viewPickup(User $user, ItemRequest $request): bool
    {
        return $user->id === $request->requester_id
            && ! $request->item->hidden_at && $this->isActiveReservation($request);
    }

    public function verify(User $user, ItemRequest $request): bool
    {
        return ! $user->is_blocked && $user->id === $request->item->owner_id
            && ! $request->item->hidden_at && $this->isActiveReservation($request);
    }

    public function cancel(User $user, ItemRequest $request): bool
    {
        return $this->isActiveReservation($request)
            && in_array($user->id, [$request->requester_id, $request->item->owner_id], true);
    }

    public function remind(User $user, ItemRequest $request): bool
    {
        return ! $request->item->hidden_at && $this->cancel($user, $request);
    }

    private function isActiveReservation(ItemRequest $request): bool
    {
        return $request->status === RequestStatus::Accepted && $request->item->status === ItemStatus::Reserved;
    }
}
