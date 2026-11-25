<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Flash;
use App\Models\FlashView;
use App\Models\Group;
use App\Models\Report;
use App\Services\EventLogger;
use App\Services\StreakService;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlashController extends Controller
{
    public function __construct(private EventLogger $events, private StreakService $streaks) {}

    /**
     * Active flashes (not yet expired), grouped by author so the frontend can
     * render one story-ring avatar per person with however many flashes they
     * have queued behind it — same shape Instagram-style story bars expect.
     */
    public function index(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $userId = $request->user()->id;
        $nicknames = GroupNicknames::map($group);
        $blockedIds = $request->user()->blockedUserIds();
        $isAdmin = $group->memberships()->where('user_id', $userId)->where('role', 'admin')->exists();

        $flashes = $group->flashes()
            ->where('expires_at', '>', now())
            ->when($blockedIds, fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->when(! $isAdmin, fn ($q) => $q->whereNull('hidden_at'))
            ->with('author:id,name,avatar_url')
            ->oldest('created_at')
            ->get();

        $viewedIds = FlashView::where('user_id', $userId)
            ->whereIn('flash_id', $flashes->pluck('id'))
            ->pluck('flash_id')
            ->all();

        $grouped = $flashes->groupBy('user_id')->map(function ($items) use ($nicknames, $viewedIds, $userId) {
            $author = $items->first()->author;
            GroupNicknames::attach($author, $nicknames);

            $items = $items->map(fn (Flash $flash) => [
                'id' => $flash->id,
                'image_url' => $flash->image_url,
                'caption' => $flash->caption,
                'created_at' => $flash->created_at,
                'expires_at' => $flash->expires_at,
                'seen_by_me' => in_array($flash->id, $viewedIds, true),
                'hidden_at' => $flash->hidden_at,
            ])->values();

            return [
                'user' => $author,
                'is_mine' => $author->id === $userId,
                'flashes' => $items,
                'has_unseen' => $items->contains(fn (array $f) => ! $f['seen_by_me']),
            ];
        })->values();

        // Unseen story-rings first (matches the convention every story feed
        // uses), most-recently-active author first within each group.
        $ordered = $grouped->sortByDesc('has_unseen')->values();

        return response()->json($ordered);
    }

    public function store(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'image_url' => ['required', 'string', 'url', 'max:2048'],
            'caption' => ['nullable', 'string', 'max:280'],
        ]);

        $flash = Flash::create([
            'group_id' => $group->id,
            'user_id' => $request->user()->id,
            'image_url' => $data['image_url'],
            'caption' => $data['caption'] ?? null,
            'expires_at' => now()->addDay(),
        ]);

        $this->events->log('flash.created', $request->user(), $group, ['flash_id' => $flash->id]);
        $this->streaks->registerActivity($request->user());

        return response()->json($flash->load('author:id,name,avatar_url'), 201);
    }

    public function markViewed(Request $request, Flash $flash): JsonResponse
    {
        $this->authorize('view', $flash->group);

        abort_if($flash->expires_at->isPast(), 404);

        FlashView::firstOrCreate(
            ['flash_id' => $flash->id, 'user_id' => $request->user()->id],
            ['viewed_at' => now()]
        );

        return response()->json(['message' => 'ok']);
    }

    /** Who has seen this flash — only its author or a group admin can check. */
    public function viewers(Request $request, Flash $flash): JsonResponse
    {
        $this->authorize('view', $flash->group);
        abort_unless($this->canModerate($request, $flash), 403);

        $nicknames = GroupNicknames::map($flash->group);

        $viewers = $flash->views()
            ->with('user:id,name,avatar_url')
            ->latest('viewed_at')
            ->get()
            ->map(function (FlashView $view) use ($nicknames) {
                GroupNicknames::attach($view->user, $nicknames);

                return ['user' => $view->user, 'viewed_at' => $view->viewed_at];
            });

        return response()->json($viewers);
    }

    /** Own flash, or a group admin moderating someone else's. */
    public function destroy(Request $request, Flash $flash): JsonResponse
    {
        abort_unless($this->canModerate($request, $flash), 403);

        $flash->delete();
        Report::markReviewedFor('flash', $flash->id);

        return response()->json(['message' => 'Flash eliminado.']);
    }

    private function canModerate(Request $request, Flash $flash): bool
    {
        if ($flash->user_id === $request->user()->id) {
            return true;
        }

        return $flash->group->memberships()
            ->where('user_id', $request->user()->id)
            ->where('role', 'admin')
            ->exists();
    }
}
