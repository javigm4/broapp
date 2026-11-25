<?php

namespace App\Services;

use App\Events\BlackjackLobbyUpdated;
use App\Models\BlackjackGame;
use App\Models\BlackjackLobby;
use App\Models\BlackjackQueueEntry;
use App\Models\Group;
use App\Models\User;
use App\Support\GroupNicknames;

/**
 * The "multijugador" switch turns Blackjack from a private solo hand into a
 * shared table: the active player just plays their own hand exactly like
 * solo (through BlackjackController, completely unchanged), and anyone else
 * who joined the room waits in line, promoted the instant the active hand
 * finishes. No shared dealer, no simultaneous seats — one player at the
 * table at a time, same as pulling up a chair to a real single console.
 */
class BlackjackTableQueue
{
    private const TURN_SECONDS = 20;

    public function __construct(private BlackjackEngine $engine) {}

    public function getOrCreate(Group $group): BlackjackLobby
    {
        return BlackjackLobby::firstOrCreate(['group_id' => $group->id]);
    }

    public function join(Group $group, User $user): BlackjackLobby
    {
        $lobby = $this->resolveIfTimedOut($this->getOrCreate($group));
        $alreadyQueued = $lobby->queueEntries()->where('user_id', $user->id)->exists();

        if ($lobby->active_user_id !== $user->id && ! $alreadyQueued) {
            if ($lobby->active_user_id === null) {
                // Atomic claim: the WHERE guard means only one of two concurrent joins on an
                // empty table can actually win this update. Without it, two unconditional
                // writes could race — the loser's write gets silently overwritten, but having
                // taken THIS branch they never queue either, leaving them neither active nor
                // queued and able to play out of turn.
                $claimed = BlackjackLobby::where('id', $lobby->id)
                    ->whereNull('active_user_id')
                    ->update(['active_user_id' => $user->id, 'turn_deadline' => now()->addSeconds(self::TURN_SECONDS)]);

                if ($claimed === 0) {
                    $lobby = $lobby->fresh();
                    if ($lobby->active_user_id !== $user->id) {
                        BlackjackQueueEntry::firstOrCreate(['lobby_id' => $lobby->id, 'user_id' => $user->id]);
                    }
                }
            } else {
                BlackjackQueueEntry::firstOrCreate(['lobby_id' => $lobby->id, 'user_id' => $user->id]);
            }
        }

        $lobby = $lobby->fresh();
        $this->broadcast($lobby);

        return $lobby;
    }

    public function leave(Group $group, User $user): void
    {
        $lobby = BlackjackLobby::where('group_id', $group->id)->first();
        if (! $lobby) {
            return;
        }
        $lobby = $this->resolveIfTimedOut($lobby);

        $lobby->queueEntries()->where('user_id', $user->id)->delete();

        if ($lobby->active_user_id !== $user->id) {
            $this->broadcast($lobby->fresh());

            return;
        }

        // Walking away mid-hand forfeits it, same as leaving a real table — otherwise an abandoned hand would block everyone waiting forever.
        BlackjackGame::where('group_id', $group->id)
            ->where('user_id', $user->id)
            ->where('status', 'player_turn')
            ->latest()
            ->first()
            ?->update(['status' => 'finished', 'outcome' => 'lose', 'payout' => 0]);

        $this->release($group, $user->id);
    }

    /** Call whenever a user's hand finishes — if they held the table and someone's waiting, passes it on and sends the outgoing player to the back of the line (never drops them into limbo, where they'd be neither active nor queued and could slip in an extra hand out of turn). If nobody's waiting, they simply keep the table. */
    public function release(Group $group, int $userId): void
    {
        $lobby = BlackjackLobby::where('group_id', $group->id)->first();
        if (! $lobby || $lobby->active_user_id !== $userId) {
            return;
        }

        $next = $lobby->queueEntries()->oldest()->first();
        if (! $next) {
            $lobby->update(['turn_deadline' => null]);

            return;
        }

        $lobby->update(['active_user_id' => $next->user_id, 'turn_deadline' => now()->addSeconds(self::TURN_SECONDS)]);
        $next->delete();
        BlackjackQueueEntry::create(['lobby_id' => $lobby->id, 'user_id' => $userId]);

        $this->broadcast($lobby->fresh());
    }

    /** Refreshes the active player's decision clock after they actually act (deal, hit) — called from BlackjackController. No-op if $userId isn't the one holding the table. */
    public function refreshDeadline(Group $group, int $userId): void
    {
        BlackjackLobby::where('group_id', $group->id)
            ->where('active_user_id', $userId)
            ->update(['turn_deadline' => now()->addSeconds(self::TURN_SECONDS)]);
    }

    /** Convenience for controllers that only have the Group handy, not a loaded BlackjackLobby — same timeout check as everywhere else. */
    public function resolveTimeoutsFor(Group $group): void
    {
        $lobby = BlackjackLobby::where('group_id', $group->id)->first();
        if ($lobby) {
            $this->resolveIfTimedOut($lobby);
        }
    }

    /**
     * If the active player let their 20s clock run out without acting,
     * forfeits whatever hand they have in progress and kicks them off the
     * table entirely (not back of the queue — they had their chance) so
     * whoever's waiting isn't stuck forever behind someone who's gone AFK.
     * Called at the top of every lobby/game endpoint so this resolves the
     * moment anyone touches the table, not just on the server's own clock.
     */
    public function resolveIfTimedOut(BlackjackLobby $lobby): BlackjackLobby
    {
        if (! $lobby->active_user_id || ! $lobby->turn_deadline || ! $lobby->turn_deadline->isPast()) {
            return $lobby;
        }

        $kickedUserId = $lobby->active_user_id;

        BlackjackGame::where('group_id', $lobby->group_id)
            ->where('user_id', $kickedUserId)
            ->where('status', 'player_turn')
            ->latest()
            ->first()
            ?->update(['status' => 'finished', 'outcome' => 'lose', 'payout' => 0]);

        $next = $lobby->queueEntries()->oldest()->first();
        $lobby->update([
            'active_user_id' => $next?->user_id,
            'turn_deadline' => $next ? now()->addSeconds(self::TURN_SECONDS) : null,
        ]);
        $next?->delete();

        $lobby = $lobby->fresh();
        $this->broadcast($lobby);

        return $lobby;
    }

    /** True when $user has joined this group's table but it isn't their turn — used to block dealing out of turn. */
    public function isBlocked(Group $group, User $user): bool
    {
        $lobby = BlackjackLobby::where('group_id', $group->id)->first();
        if (! $lobby) {
            return false;
        }

        $lobby = $this->resolveIfTimedOut($lobby);
        if ($lobby->active_user_id === $user->id) {
            return false;
        }

        return $lobby->queueEntries()->where('user_id', $user->id)->exists();
    }

    /** Call after every deal/hit/stand — the active player's own request already got its response, this is what lets everyone else at the table watch their hand live. No-op if $userId isn't actually the one holding the table (e.g. an unrelated solo player elsewhere in the group). */
    public function broadcastHand(Group $group, int $userId): void
    {
        $lobby = BlackjackLobby::where('group_id', $group->id)->first();
        if ($lobby && $lobby->active_user_id === $userId) {
            $this->broadcast($lobby);
        }
    }

    public function present(BlackjackLobby $lobby): array
    {
        $nicknames = GroupNicknames::map($lobby->group);

        $active = $lobby->activeUser;
        $activeHand = null;

        if ($active) {
            GroupNicknames::attach($active, $nicknames);
            $activeHand = $this->presentHand($lobby->group_id, $active->id);
        }

        $queue = $lobby->queueEntries()->with('user:id,name,avatar_url')->oldest()->get()
            ->map(function (BlackjackQueueEntry $entry) use ($nicknames) {
                GroupNicknames::attach($entry->user, $nicknames);

                return [
                    'user_id' => $entry->user_id,
                    'name' => $entry->user->nickname ?: $entry->user->name,
                    'avatar_url' => $entry->user->avatar_url,
                ];
            })->values();

        return [
            'active_user_id' => $lobby->active_user_id,
            'active_user_name' => $active ? ($active->nickname ?: $active->name) : null,
            'active_user_avatar' => $active->avatar_url ?? null,
            'active_hand' => $activeHand,
            'turn_deadline' => $lobby->turn_deadline?->toIso8601String(),
            'queue' => $queue,
        ];
    }

    /** The active player's current hand, shaped exactly like solo's own view of it (same dealer hole-card hiding while they're still deciding) — so a spectator sees precisely what's happening, live. */
    private function presentHand(int $groupId, int $userId): ?array
    {
        $game = BlackjackGame::where('group_id', $groupId)->where('user_id', $userId)->latest()->first();
        if (! $game) {
            return null;
        }

        $hideDealerHole = $game->status === 'player_turn';

        return [
            'status' => $game->status,
            'bet' => $game->bet,
            'player_cards' => $game->player_cards,
            'player_value' => $this->engine->handValue($game->player_cards),
            'dealer_cards' => $hideDealerHole ? [$game->dealer_cards[0]] : $game->dealer_cards,
            'dealer_value' => $hideDealerHole ? null : $this->engine->handValue($game->dealer_cards),
            'outcome' => $game->outcome,
            'payout' => $game->payout,
        ];
    }

    private function broadcast(BlackjackLobby $lobby): void
    {
        broadcast(new BlackjackLobbyUpdated($lobby->group_id, $this->present($lobby)));
    }
}
