<?php

namespace App\Services;

use App\Models\GroupMember;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Three gentle daily nudges aimed at the "open the app at least once a day"
 * goal. Each is self-limiting by what it queries rather than by extra
 * bookkeeping — see each method's own note for why it naturally stops
 * nagging once it's no longer relevant.
 */
class EngagementReminderService
{
    public function __construct(private NotificationDispatcher $notifications) {}

    /**
     * A streak dies at midnight if today passes with no post/flash — i.e.
     * its last claim was exactly yesterday (see StreakService). Once it
     * actually breaks, last_streak_claim_at is two-plus days old (until the
     * next post resets it to today), so this stops nagging a dead streak
     * on its own without needing to track who's already been told.
     */
    public function sendStreakReminders(): int
    {
        $count = 0;

        User::where('login_streak', '>', 0)
            ->whereDate('last_streak_claim_at', now()->subDay()->toDateString())
            ->get()
            ->each(function (User $user) use (&$count) {
                $this->notifications->notifyOne($user, 'streak.at_risk', ['streak' => $user->login_streak]);
                $count++;
            });

        return $count;
    }

    /** Every membership whose daily free pack is still unclaimed — meant to fire every day it's true, same as the pack itself resetting daily. */
    public function sendFreePackReminders(): int
    {
        $count = 0;

        GroupMember::query()
            ->where(function ($query) {
                $query->whereNull('free_pack_claimed_at')
                    ->orWhereDate('free_pack_claimed_at', '<', now()->toDateString());
            })
            ->with(['user', 'group'])
            ->get()
            ->each(function (GroupMember $membership) use (&$count) {
                if (! $membership->user || ! $membership->group) {
                    return;
                }

                $this->notifications->notifyOne($membership->user, 'album.free_pack_ready', [
                    'group_id' => $membership->group_id,
                ]);
                $count++;
            });

        return $count;
    }

    /**
     * Catches a user once, in a fixed [2, 3) day window since their most
     * recent authenticated request (Sanctum stamps last_used_at on every
     * token it checks, so no extra "last seen" tracking is needed) —
     * a single nudge around the two-day mark, not a daily guilt trip for
     * everyone who's been gone longer than that.
     */
    public function sendInactivityReminders(): int
    {
        $count = 0;

        $userIds = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->selectRaw('tokenable_id, MAX(last_used_at) as last_active_at')
            ->groupBy('tokenable_id')
            ->havingBetween('last_active_at', [now()->subDays(3), now()->subDays(2)])
            ->pluck('tokenable_id');

        User::whereIn('id', $userIds)
            ->whereHas('groups')
            ->get()
            ->each(function (User $user) use (&$count) {
                $this->notifications->notifyOne($user, 'engagement.inactive', []);
                $count++;
            });

        return $count;
    }
}
