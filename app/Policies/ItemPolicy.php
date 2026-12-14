<?php

namespace App\Policies;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ItemPolicy
{
    public function view(?User $user, Item $item): Response
    {
        return $item->hidden_at ? Response::denyAsNotFound() : Response::allow();
    }

    public function create(User $user): bool
    {
        return ! $user->is_blocked;
    }

    public function giveAwayLeftovers(User $user, Item $item): bool
    {
        return ! $user->is_blocked && ! $item->hidden_at && $item->receiver_id === $user->id
            && $item->status === ItemStatus::Given && $item->given_at !== null;
    }

    public function update(User $user, Item $item): bool
    {
        return ! $user->is_blocked && $item->owner_id === $user->id && ! $item->hidden_at
            && in_array($item->status, [ItemStatus::Available, ItemStatus::Expired], true);
    }

    public function delete(User $user, Item $item): bool
    {
        return $this->update($user, $item);
    }
}
