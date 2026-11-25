<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * Any member of the post's group can view it, comment and like it.
     */
    public function view(User $user, Post $post): bool
    {
        return $this->isMember($user, $post);
    }

    public function interact(User $user, Post $post): bool
    {
        return $this->isMember($user, $post);
    }

    /**
     * The author can delete their own post only within 30 minutes of
     * posting it — after that, only a group admin can. Admins can always
     * delete any post, no time limit.
     */
    public function delete(User $user, Post $post): bool
    {
        if ($this->isAdmin($user, $post)) {
            return true;
        }

        return $post->user_id === $user->id && $post->created_at->diffInMinutes(now()) <= 30;
    }

    /**
     * Only a group admin can break a confession's anonymity (moderation).
     */
    public function revealAuthor(User $user, Post $post): bool
    {
        return $this->isAdmin($user, $post);
    }

    private function isMember(User $user, Post $post): bool
    {
        return $post->group->memberships()->where('user_id', $user->id)->exists();
    }

    private function isAdmin(User $user, Post $post): bool
    {
        return $post->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
