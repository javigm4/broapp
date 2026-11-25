<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\EventLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LikeController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function store(Request $request, Post $post): JsonResponse
    {
        $this->authorize('interact', $post);

        $like = $post->likes()->firstOrCreate(['user_id' => $request->user()->id]);

        if ($like->wasRecentlyCreated) {
            $this->events->log('post.liked', $request->user(), $post->group, ['post_id' => $post->id]);
        }

        return response()->json(['likes_count' => $post->likes()->count()], 201);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        $this->authorize('interact', $post);

        $post->likes()->where('user_id', $request->user()->id)->delete();

        return response()->json(['likes_count' => $post->likes()->count()]);
    }
}
