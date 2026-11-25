<?php

namespace App\Http\Controllers\Api;

use App\Events\PostPublished;
use App\Events\VoteResponded;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vote\StoreVoteRequest;
use App\Http\Requests\Vote\StoreVoteResponseRequest;
use App\Models\Group;
use App\Models\Post;
use App\Models\Vote;
use App\Services\EventLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $votes = $group->votes()->with('creator:id,name,avatar_url')->latest()->get();
        $votes->each->resolveIfNeeded();

        return response()->json($votes->map(fn (Vote $vote) => $this->decorate($vote, $request->user()->id)));
    }

    public function store(StoreVoteRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        $vote = Vote::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        $this->events->log('vote.created', $request->user(), $group, [
            'vote_id' => $vote->id,
            'group_id' => $group->id,
            'question' => $vote->question,
        ]);

        $vote->load('creator:id,name,avatar_url');
        $this->postToFeed($group, $request->user()->id, $vote);

        return response()->json($this->decorate($vote, $request->user()->id), 201);
    }

    /** A new poll is announced in the feed too, with the poll embedded so members can vote right there. */
    private function postToFeed(Group $group, int $userId, Vote $vote): void
    {
        $post = Post::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'body' => "🗳️ Nueva votación: {$vote->question}",
            'vote_id' => $vote->id,
        ]);

        $post->load('author:id,name,avatar_url')->loadCount('likes');
        $post->setRelation('vote', $vote);

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function show(Request $request, Vote $vote): JsonResponse
    {
        $this->authorize('view', $vote);

        $vote->resolveIfNeeded();
        $vote->load('creator:id,name,avatar_url');

        return response()->json($this->decorate($vote, $request->user()->id));
    }

    public function respond(StoreVoteResponseRequest $request, Vote $vote): JsonResponse
    {
        $this->authorize('respond', $vote);

        if ($request->validated('option_index') >= count($vote->options)) {
            return response()->json(['message' => 'Opción no válida.'], 422);
        }

        $vote->responses()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['option_index' => $request->validated('option_index')]
        );

        $vote = $vote->fresh('creator:id,name,avatar_url');

        try {
            broadcast(new VoteResponded($vote))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json($this->decorate($vote, $request->user()->id));
    }

    private function decorate(Vote $vote, int $userId): array
    {
        $myResponse = $vote->responses()->where('user_id', $userId)->first();

        return [
            ...$vote->toArray(),
            'tally' => $vote->tally(),
            'total_responses' => $vote->responses()->count(),
            'my_response' => $myResponse?->option_index,
            'is_expired' => $vote->isExpired(),
        ];
    }
}
