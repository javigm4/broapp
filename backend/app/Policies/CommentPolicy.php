<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * The author or a group admin can delete a comment.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $this->isAdmin($user, $comment);
    }

    private function isAdmin(User $user, Comment $comment): bool
    {
        return $comment->post->group->memberships()
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();
    }
}
