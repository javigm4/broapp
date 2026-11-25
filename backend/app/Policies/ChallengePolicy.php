<?php

namespace App\Policies;

use App\Models\Challenge;
use App\Models\User;

class ChallengePolicy
{
    public function view(User $user, Challenge $challenge): bool
    {
        return $challenge->group->memberships()->where('user_id', $user->id)->exists();
    }

    /** Only the group admin creates challenges and sets their karma reward. */
    public function manageContent(User $user, Challenge $challenge): bool
    {
        return $challenge->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }

    /**
     * A targeted challenge is only completed by the person it was assigned
     * to — not the admin, not anyone else — since it's their own claim that
     * they did it. An open challenge (no target_user_id) has no single
     * "assignee" to defer to, so the admin decides who gets the karma.
     */
    public function complete(User $user, Challenge $challenge): bool
    {
        if ($challenge->target_user_id) {
            return $user->id === $challenge->target_user_id;
        }

        return $this->manageContent($user, $challenge);
    }
}
