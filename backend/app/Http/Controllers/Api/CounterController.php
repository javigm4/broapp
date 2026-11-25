<?php

namespace App\Http\Controllers\Api;

use App\Events\PostPublished;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\StoreCounterRequest;
use App\Models\Counter;
use App\Models\CounterEntry;
use App\Models\Group;
use App\Models\Post;
use App\Services\EventLogger;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterController extends Controller
{
    public function __construct(private EventLogger $events) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $counters = $group->counters()
            ->with(['subject:id,name,avatar_url', 'creator:id,name,avatar_url'])
            ->get();

        $counters->each(fn (Counter $counter) => $this->maybeNotifyCountdownFinished($counter));

        $nicknames = GroupNicknames::map($group);

        return response()->json($counters->map(fn (Counter $counter) => $this->withStats($counter, $nicknames)));
    }

    /** Combined leaderboard across every "group"-type counter (individual counters are about one person, so they're excluded). */
    public function groupRanking(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $counterIds = $group->counters()->where('type', 'group')->pluck('id');

        $ranking = CounterEntry::whereIn('counter_id', $counterIds)
            ->selectRaw('user_id, SUM(amount) as total')
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->with('user:id,name,avatar_url')
            ->get();

        $nicknames = GroupNicknames::map($group);
        $ranking->each(fn ($row) => GroupNicknames::attach($row->user, $nicknames));

        return response()->json($ranking);
    }

    public function store(StoreCounterRequest $request, Group $group): JsonResponse
    {
        $this->authorize('manageContent', $group);

        if ($request->validated('type') === 'individual') {
            $isMember = $group->memberships()->where('user_id', $request->validated('subject_user_id'))->exists();

            if (! $isMember) {
                return response()->json(['message' => 'El sujeto del contador debe ser miembro del grupo.'], 422);
            }
        }

        $counter = Counter::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
        ]);

        $counter->load(['subject:id,name,avatar_url', 'creator:id,name,avatar_url']);
        $this->postToFeed($group, $request->user()->id, $counter);

        return response()->json($this->withStats($counter, GroupNicknames::map($group)), 201);
    }

    /** A new counter (including a countdown) is announced in the feed too, so it isn't buried in its own tab. */
    private function postToFeed(Group $group, int $userId, Counter $counter): void
    {
        $body = $counter->isCountdown()
            ? "⏳ Nueva cuenta atrás: {$counter->name}"
            : "🔢 Nuevo contador: {$counter->name}";

        $post = Post::create([
            'group_id' => $group->id,
            'user_id' => $userId,
            'body' => $body,
            'counter_id' => $counter->id,
        ]);

        $post->load('author:id,name,avatar_url')->loadCount('likes');
        $post->setRelation('counter', $counter);

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function show(Counter $counter): JsonResponse
    {
        $this->authorize('view', $counter);

        $counter->load(['subject:id,name,avatar_url', 'creator:id,name,avatar_url']);
        $this->maybeNotifyCountdownFinished($counter);

        return response()->json($this->withStats($counter, GroupNicknames::map($counter->group)));
    }

    public function update(Request $request, Counter $counter): JsonResponse
    {
        $this->authorize('update', $counter);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $counter->update($data);

        return response()->json($this->withStats($counter, GroupNicknames::map($counter->group)));
    }

    public function destroy(Counter $counter): JsonResponse
    {
        $this->authorize('delete', $counter);

        $counter->delete();

        return response()->json(['message' => 'Contador eliminado.']);
    }

    private function withStats(Counter $counter, array $nicknames = []): array
    {
        GroupNicknames::attach($counter->subject, $nicknames);
        GroupNicknames::attach($counter->creator, $nicknames);

        return [
            ...$counter->toArray(),
            'total' => $counter->total(),
            'streak' => $counter->currentStreak(),
        ];
    }

    /** Fires the "time's up" notification once, the first time a finished countdown is read. */
    private function maybeNotifyCountdownFinished(Counter $counter): void
    {
        if (! $counter->isCountdown() || $counter->finished_notified_at !== null || ! $counter->target_at->isPast()) {
            return;
        }

        $counter->update(['finished_notified_at' => now()]);

        $this->events->log('counter.countdown_finished', null, $counter->group, [
            'counter_id' => $counter->id,
            'counter_name' => $counter->name,
        ]);
    }
}
