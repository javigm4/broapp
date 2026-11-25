<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        $this->authorize('interact', $post);

        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $this->events->log('post.commented', $request->user(), $post->group, [
            'post_id' => $post->id,
            'comment_id' => $comment->id,
        ]);

        $comment->load('author:id,name,avatar_url');
        GroupNicknames::attach($comment->author, GroupNicknames::map($post->group));

        return response()->json($comment, 201);
    }

    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $comment->delete();
        Report::markReviewedFor('comment', $comment->id);

        return response()->json(['message' => 'Comentario eliminado.']);
    }
}
