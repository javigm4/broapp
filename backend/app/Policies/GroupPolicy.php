<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    /**
     * Any authenticated user can list their own groups (scoped in the controller).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Only members of the group can view its details.
     */
    public function view(User $user, Group $group): bool
    {
        return $group->memberships()->where('user_id', $user->id)->exists();
    }

    /**
     * Any authenticated user can create a group (they become its admin).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only a group admin can update the group.
     */
    public function update(User $user, Group $group): bool
    {
        return $this->isAdmin($user, $group);
    }

    /**
     * Only a group admin can delete the group.
     */
    public function delete(User $user, Group $group): bool
    {
        return $this->isAdmin($user, $group);
    }

    /**
     * Only a group admin can manage members (kick, change roles, regenerate invite code).
     */
    public function manageMembers(User $user, Group $group): bool
    {
        return $this->isAdmin($user, $group);
    }

    public function manageContent(User $user, Group $group): bool
    {
        return $this->isAdmin($user, $group);
    }

    private function isAdmin(User $user, Group $group): bool
    {
        return $group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
