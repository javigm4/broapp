<?php

namespace App\Http\Controllers\Api;

use App\Events\PostPublished;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Models\ConfessionAccessLog;
use App\Models\Group;
use App\Models\Post;
use App\Models\Report;
use App\Services\EventLogger;
use App\Services\StreakService;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PostController extends Controller
{
    public function __construct(private EventLogger $events, private StreakService $streaks) {}

    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        // Blocking hides content both ways — the viewer never sees a post/comment from someone
        // on either side of a block, without needing to leave the group or confront them.
        $blockedIds = $request->user()->blockedUserIds();

        // A reported post/comment is hidden from the group the instant it's reported — admins
        // still need to SEE it to decide whether to restore or delete it, everyone else doesn't.
        $isAdmin = $group->memberships()->where('user_id', $request->user()->id)->where('role', 'admin')->exists();

        $query = $group->posts()
            ->whereNull('parent_post_id')
            ->when($blockedIds, fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->when(! $isAdmin, fn ($q) => $q->whereNull('hidden_at'))
            ->with([
                'author:id,name,avatar_url',
                'comments' => function ($q) use ($blockedIds, $isAdmin) {
                    if ($blockedIds) {
                        $q->whereNotIn('user_id', $blockedIds);
                    }
                    if (! $isAdmin) {
                        $q->whereNull('hidden_at');
                    }
                    $q->with('author:id,name,avatar_url');
                },
                'likes.user:id,name,avatar_url',
                'photoChainChallenge',
                'vote.creator:id,name,avatar_url',
                'vote.responses',
                'counter.creator:id,name,avatar_url',
                'counter.subject:id,name,avatar_url',
            ])
            ->withCount('likes')
            ->latest();

        // The main Feed only shows the last week — older posts still exist
        // and stay reachable via the group's full "Posts" archive.
        if ($request->query('scope') === 'recent') {
            $query->where('created_at', '>=', now()->subDays(7));
        }

        $posts = $query->paginate(20);

        return response()->json($this->decoratePage($posts, $request->user()->id, GroupNicknames::map($group)));
    }

    public function store(StorePostRequest $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        if ($chainId = $request->validated('photo_chain_challenge_id')) {
            $challenge = $group->photoChainChallenges()->findOrFail($chainId);

            if ($challenge->status !== 'active') {
                return response()->json(['message' => 'Este reto de cadena de fotos ya se cerró.'], 422);
            }
        }

        // The FormRequest only checks that the id exists at all (exists:posts,id) — without this,
        // a member of group A could set parent_post_id to a post belonging to private group B they
        // aren't in, linking cross-tenant data. findOrFail() 404s unless the parent is in THIS group.
        if ($parentId = $request->validated('parent_post_id')) {
            $group->posts()->findOrFail($parentId);
        }

        $post = Post::create([
            ...$request->validated(),
            'group_id' => $group->id,
            'user_id' => $request->user()->id,
        ]);

        $post->load(['author:id,name,avatar_url', 'photoChainChallenge'])->loadCount('likes');

        try {
            broadcast(new PostPublished($post))->toOthers();
        } catch (\Throwable $exception) {
            report($exception);
        }
        $this->events->log('post.created', $request->user(), $group, [
            'post_id' => $post->id,
            'excerpt' => $post->is_anonymous ? null : ($post->body ? str($post->body)->limit(80)->toString() : null),
            'is_anonymous' => $post->is_anonymous,
        ]);
        $this->streaks->registerActivity($request->user());

        return response()->json($this->decorateOne($post, $request->user()->id, GroupNicknames::map($group)), 201);
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        $post->load([
            'author:id,name,avatar_url',
            'comments.author:id,name,avatar_url',
            'likes.user:id,name,avatar_url',
            'photoChainChallenge',
            'vote.creator:id,name,avatar_url',
            'vote.responses',
            'counter.creator:id,name,avatar_url',
            'counter.subject:id,name,avatar_url',
        ])->loadCount('likes');

        return response()->json($this->decorateOne($post, $request->user()->id, GroupNicknames::map($post->group)));
    }

    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();
        Report::markReviewedFor('post', $post->id);

        return response()->json(['message' => 'Publicación eliminada.']);
    }

    /**
     * Admin-only moderation reveal for an anonymous confession. Logged so
     * there's an audit trail of who broke a confession's anonymity and when.
     */
    public function revealAuthor(Request $request, Post $post): JsonResponse
    {
        $this->authorize('revealAuthor', $post);

        ConfessionAccessLog::create([
            'post_id' => $post->id,
            'viewed_by' => $request->user()->id,
        ]);

        return response()->json($post->author()->select('id', 'name', 'avatar_url')->first());
    }

    private function decoratePage(LengthAwarePaginator $paginator, int $userId, array $nicknames): array
    {
        $paginator->getCollection()->transform(fn (Post $post) => $this->decorateOne($post, $userId, $nicknames));

        return $paginator->toArray();
    }

    private function decorateOne(Post $post, int $userId, array $nicknames): array
    {
        GroupNicknames::attach($post->author, $nicknames);
        foreach ($post->comments ?? [] as $comment) {
            GroupNicknames::attach($comment->author, $nicknames);
        }
        foreach ($post->likes ?? [] as $like) {
            GroupNicknames::attach($like->user, $nicknames);
        }
        if ($post->vote) {
            GroupNicknames::attach($post->vote->creator, $nicknames);
        }
        if ($post->counter) {
            GroupNicknames::attach($post->counter->creator, $nicknames);
            GroupNicknames::attach($post->counter->subject, $nicknames);
        }

        $data = [
            ...$post->toArray(),
            'liked_by_me' => $post->likes->contains('user_id', $userId),
            // Computed from the real (undisclosed) user_id before redaction,
            // so an anonymous author can still recognize/delete their own
            // confession without anyone else being able to tell it's theirs.
            'is_mine' => $post->user_id === $userId,
        ];

        if ($post->vote) {
            $data['vote'] = [
                ...$post->vote->toArray(),
                'tally' => $post->vote->tally(),
                'total_responses' => $post->vote->responses->count(),
                'my_response' => $post->vote->responses->firstWhere('user_id', $userId)?->option_index,
                'is_expired' => $post->vote->isExpired(),
            ];
        }

        if ($post->counter) {
            $data['counter'] = [
                ...$post->counter->toArray(),
                'total' => $post->counter->total(),
                'streak' => $post->counter->currentStreak(),
            ];
        }

        if ($post->is_anonymous) {
            $data['user_id'] = null;
            $data['author'] = null;
        }

        return $data;
    }
}
