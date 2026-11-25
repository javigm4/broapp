<?php

namespace App\Policies;

use App\Models\Fine;
use App\Models\User;

class FinePolicy
{
    public function view(User $user, Fine $fine): bool
    {
        return $fine->group->memberships()->where('user_id', $user->id)->exists();
    }

    /**
     * Only the accused member can accept or appeal their own fine.
     */
    public function respond(User $user, Fine $fine): bool
    {
        return $fine->user_id === $user->id && $fine->status === 'pendiente';
    }
}
