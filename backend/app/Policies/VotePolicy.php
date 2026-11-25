<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vote;

class VotePolicy
{
    public function view(User $user, Vote $vote): bool
    {
        return $this->isMember($user, $vote);
    }

    public function respond(User $user, Vote $vote): bool
    {
        return $this->isMember($user, $vote) && ! $vote->isExpired();
    }

    public function manageContent(User $user, Vote $vote): bool
    {
        return $vote->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }

    private function isMember(User $user, Vote $vote): bool
    {
        return $vote->group->memberships()->where('user_id', $user->id)->exists();
    }
}
