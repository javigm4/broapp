<?php

namespace App\Support;

use App\Models\Group;
use Illuminate\Database\Eloquent\Model;

/**
 * A nickname is a per-group override of a member's display name (set by an
 * admin), stored on group_members — not on the user itself, since the same
 * person can have a different mote in each group they're in. Anywhere a
 * user's name shows up inside a group (feed, challenges, votes, ...) should
 * prefer their nickname there, so this attaches it onto already-loaded User
 * relations rather than re-querying per row.
 */
class GroupNicknames
{
    /** @return array<int, string> user_id => nickname, only for members who have one set. */
    public static function map(Group $group): array
    {
        return $group->memberships()->whereNotNull('nickname')->pluck('nickname', 'user_id')->all();
    }

    /** Sets a `nickname` attribute on a loaded User (or any) model so it serializes into the JSON response. */
    public static function attach(?Model $user, array $map): void
    {
        if ($user) {
            $user->setAttribute('nickname', $map[$user->getKey()] ?? null);
        }
    }
}
