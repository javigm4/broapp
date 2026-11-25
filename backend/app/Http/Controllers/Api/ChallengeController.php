<?php

namespace App\Http\Controllers\Api;

use App\Events\PostPublished;
use App\Http\Controllers\Controller;
use App\Http\Requests\Challenge\StoreChallengeRequest;
use App\Models\Challenge;
use App\Models\Group;
use App\Models\Post;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChallengeController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $challenges = $group->challenges()
            ->with(['creator:id,name,avatar_url', 'target:id,name,avatar_url', 'completer:id,name,avatar_url'])
            ->latest()
            ->get();

        $nicknames = GroupNicknames::map($group);
        $challenges->each(function (Challenge $challenge) use ($nicknames) {
            GroupNicknames::attach($challenge->creator, $nicknames);
            GroupNicknames::attach($challenge->target, $nicknames);
            GroupNicknames::attach($challenge->completer, $nicknames);
        });

        return response()->json($challenges);
    }

    public function store(StoreChallengeRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        if ($request->validated('target_user_id')) {
            $isMember = $group->memberships()->where('user_id', $request->validated('target_user_id'))->exists();

            if (! $isMember) {
                return response()->json(['message' => 'El objetivo del reto debe ser miembro del grupo.'], 422);
            }
        }

        $challenge = Challenge::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        $this->events->log('challenge.created', $request->user(), $group, [
            'challenge_id' => $challenge->id,
            'title' => $challenge->title,
            'karma_reward' => $challenge->karma_reward,
        ]);

        $nicknames = GroupNicknames::map($group);
        $challenge->load(['creator:id,name,avatar_url', 'target:id,name,avatar_url']);
        GroupNicknames::attach($challenge->creator, $nicknames);
        GroupNicknames::attach($challenge->target, $nicknames);

        $this->postToFeed($group, $request->user()->id, $challenge);

        return response()->json($challenge, 201);
    }

    /** A new challenge is announced in the feed like any other post, so nobody has to go looking for it in "Retos". */
    private function postToFeed(Group $group, int $userId, Challenge $challenge): void
    {
        $body = $challenge->target_user_id
            ? "🎯 Nuevo reto para {$challenge->target->name}: {$challenge->title}"
            : "🎯 Nuevo reto: {$challenge->title}";

        $post = Post::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'body' => $body,
        ]);

        $post->load('author:id,name,avatar_url')->loadCount('likes');

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /**
     * For a targeted challenge, only the person it's assigned to can mark it
     * done — it's their own claim. For an open/general challenge (no
     * target_user_id) there's no single assignee, so the admin decides who
     * gets the karma via completed_by.
     */
    public function complete(Request $request, Challenge $challenge): JsonResponse
    {
        $this->authorize('complete', $challenge);

        if ($challenge->isCompleted()) {
            return response()->json(['message' => 'Este reto ya estaba completado.'], 422);
        }

        $completerId = $challenge->target_user_id;

        if (! $completerId) {
            $data = $request->validate(['completed_by' => ['required', 'integer', 'exists:users,id']]);
            $completerId = $data['completed_by'];

            if (! $challenge->group->memberships()->where('user_id', $completerId)->exists()) {
                return response()->json(['message' => 'Esa persona no es miembro del grupo.'], 422);
            }
        }

        // Atomically claim the completion first — two concurrent requests both reading
        // isCompleted()==false above would otherwise both pay out the reward. Only the
        // request whose UPDATE actually flips a still-pending row proceeds to pay karma.
        $claimed = Challenge::where('id', $challenge->id)
            ->where('status', '!=', 'completed')
            ->update([
                'status' => 'completed',
                'completed_by' => $completerId,
                'completed_at' => now(),
            ]);

        if ($claimed === 0) {
            return response()->json(['message' => 'Este reto ya estaba completado.'], 422);
        }

        $membership = $challenge->group->memberships()->where('user_id', $completerId)->firstOrFail();
        $membership->increment('karma_points', $challenge->karma_reward);

        $this->events->log('challenge.completed', $request->user(), $challenge->group, [
            'challenge_id' => $challenge->id,
            'title' => $challenge->title,
            'karma_reward' => $challenge->karma_reward,
            'completer_id' => $completerId,
        ]);

        $nicknames = GroupNicknames::map($challenge->group);
        $challenge = $challenge->fresh()->load(['creator:id,name,avatar_url', 'target:id,name,avatar_url', 'completer:id,name,avatar_url']);
        GroupNicknames::attach($challenge->creator, $nicknames);
        GroupNicknames::attach($challenge->target, $nicknames);
        GroupNicknames::attach($challenge->completer, $nicknames);

        return response()->json($challenge);
    }
}
