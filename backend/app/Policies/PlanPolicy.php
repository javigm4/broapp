<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    public function view(User $user, Plan $plan): bool
    {
        return $this->isMember($user, $plan);
    }

    /**
     * Only a group admin can create/edit/delete plans (the group's admin is
     * the one organizing meetups — see GroupPolicy::manageContent for the
     * equivalent check used before a plan even exists, at creation time).
     */
    public function manageContent(User $user, Plan $plan): bool
    {
        return $plan->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }

    private function isMember(User $user, Plan $plan): bool
    {
        return $plan->group->memberships()->where('user_id', $user->id)->exists();
    }
}
