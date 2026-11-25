<?php

namespace App\Policies;

use App\Models\Counter;
use App\Models\User;

class CounterPolicy
{
    /** Any member can view counters and log entries; only admins can rename/delete the counter itself. */
    public function view(User $user, Counter $counter): bool
    {
        return $this->isMember($user, $counter);
    }

    public function addEntry(User $user, Counter $counter): bool
    {
        return $this->isMember($user, $counter);
    }

    /**
    * Only a group admin can rename/delete a counter.
     */
    public function update(User $user, Counter $counter): bool
    {
        return $this->isAdmin($user, $counter);
    }

    public function delete(User $user, Counter $counter): bool
    {
        return $this->update($user, $counter);
    }

    private function isMember(User $user, Counter $counter): bool
    {
        return $counter->group->memberships()->where('user_id', $user->id)->exists();
    }

    private function isAdmin(User $user, Counter $counter): bool
    {
        return $counter->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
