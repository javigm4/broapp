<?php

namespace App\Policies;

use App\Models\LostItem;
use App\Models\User;

class LostItemPolicy
{
    public function view(User $user, LostItem $item): bool
    {
        return $item->group->memberships()->where('user_id', $user->id)->exists();
    }
}
