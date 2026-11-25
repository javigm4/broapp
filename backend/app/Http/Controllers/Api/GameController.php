<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GameScore;
use App\Models\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    private const DEFAULT_KARMA_PER_LEVEL = 2;

    /**
     * Claims the karma reward for crossing a level/point threshold — pays
     * out every time, every playthrough, no "only your first-ever visit to
     * this level" gate. (Was idempotent-per-level before; removed on request
     * since it made replays that didn't beat a personal best pay nothing,
     * which read as "the game gives 0 karma now" to anyone who wasn't
     * already at their record.)
     *
     * `amount` lets a specific game pay a different amount per point (e.g.
     * Flappy pays 1 karma per pipe instead of the usual flat 2 per level) —
     * every other caller omits it and keeps the default.
     *
     * This endpoint has no way to verify the client's claimed game/level
     * actually happened — it's trivially scriptable. The daily cap below is
     * the real backstop: every playthrough still records and still reports
     * success, but once a user has collected `game_karma_daily_cap` for this
     * group today, further claims award 0 extra karma instead of erroring,
     * so a scripted loop plateaus instead of farming indefinitely.
     */
    public function claim(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'game' => ['required', 'string', 'max:50'],
            'level' => ['required', 'integer', 'min:1', 'max:1000'],
            'amount' => ['sometimes', 'integer', 'min:1', 'max:5'],
        ]);

        $amount = $data['amount'] ?? self::DEFAULT_KARMA_PER_LEVEL;
        $userId = $request->user()->id;

        return DB::transaction(function () use ($group, $data, $amount, $userId) {
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $cap = (int) config('broapp.game_karma_daily_cap', 40);
            $earnedToday = GameScore::where('group_id', $group->id)
                ->where('user_id', $userId)
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('karma_awarded');

            $awarded = max(0, min($amount, $cap - $earnedToday));

            GameScore::create([
                'group_id' => $group->id,
                'user_id' => $userId,
                'game' => $data['game'],
                'level' => $data['level'],
                'karma_awarded' => $awarded,
            ]);

            if ($awarded > 0) {
                $membership->increment('karma_points', $awarded);
            }

            return response()->json([
                'awarded' => $awarded > 0,
                'karma_awarded' => $awarded,
                'karma_points' => $membership->fresh()->karma_points,
            ]);
        });
    }
}
