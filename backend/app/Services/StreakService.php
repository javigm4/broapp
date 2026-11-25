<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The daily streak completes by actually creating something — a post or a
 * flash/story — not by just opening the app, so it drives real content
 * instead of a hollow "I tapped a button" check-in. Called from both
 * PostController::store() and FlashController::store(); only the first
 * qualifying action each day advances it, so posting five times in one day
 * doesn't inflate the streak or stack the reward.
 */
class StreakService
{
    private const BASE_REWARD = 1;
    private const MILESTONE_BONUSES = [7 => 5, 30 => 20];

    /** Caps how many of the user's groups get credited per day — without this, joining dozens of groups and posting once would multiply the same daily reward into every one of them. */
    private const MAX_REWARDED_GROUPS = 10;

    /** @return array{streak: int, reward: int, milestone: bool}|null null if today's streak was already registered. */
    public function registerActivity(User $user): ?array
    {
        return DB::transaction(function () use ($user) {
            // Re-fetch under a row lock so two near-simultaneous calls (e.g. a post and a
            // flash fired together) can't both read "not registered today" and both pay out.
            $locked = User::where('id', $user->id)->lockForUpdate()->first();

            if ($locked->last_streak_claim_at?->isToday()) {
                return null;
            }

            $continuesStreak = $locked->last_streak_claim_at?->isYesterday() ?? false;
            $locked->login_streak = $continuesStreak ? $locked->login_streak + 1 : 1;
            $locked->last_streak_claim_at = now();
            $locked->save();

            $reward = self::BASE_REWARD + (self::MILESTONE_BONUSES[$locked->login_streak] ?? 0);

            foreach ($locked->groups->take(self::MAX_REWARDED_GROUPS) as $group) {
                $group->memberships()->where('user_id', $locked->id)->increment('karma_points', $reward);
            }

            $user->login_streak = $locked->login_streak;
            $user->last_streak_claim_at = $locked->last_streak_claim_at;

            return [
                'streak' => $locked->login_streak,
                'reward' => $reward,
                'milestone' => isset(self::MILESTONE_BONUSES[$locked->login_streak]),
            ];
        });
    }
}
