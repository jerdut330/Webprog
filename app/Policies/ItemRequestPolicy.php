<?php

namespace App\Policies;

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
}
