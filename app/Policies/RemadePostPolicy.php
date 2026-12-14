<?php

namespace App\Policies;

use App\Models\RemadePost;
use App\Models\User;

class RemadePostPolicy
{
    public function update(User $user, RemadePost $project): bool
    {
        return ! $user->is_blocked && $project->author_id === $user->id;
    }

    public function delete(User $user, RemadePost $project): bool
    {
        return $this->update($user, $project);
    }
}
