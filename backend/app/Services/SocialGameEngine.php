<?php

namespace App\Services;

use App\Events\SocialGameUpdated;
use App\Models\SocialGame;
use App\Models\SocialGameNightAction;
use App\Models\SocialGamePlayer;
use App\Models\SocialGameVote;
use App\Support\GroupNicknames;
use Illuminate\Support\Collection;

/**
 * One shared state machine powers every "en grupo" social-deduction game
 * (Impostor / Lobo) — same phases and tally logic either way, only the role
 * names differ (see config()). Deliberately the "classic, no special roles"
 * ruleset: evil players collectively choose a night kill, everyone discusses,
 * everyone votes, repeat until one side can no longer be outnumbered.
 */
class SocialGameEngine
{
    public const MIN_PLAYERS = 4;

    /** @return array{evil: string, good: string, label: string} */
    public static function config(string $mode): array
    {
        return match ($mode) {
            'impostor' => ['evil' => 'impostor', 'good' => 'crewmate', 'label' => 'Impostor'],
            'werewolf' => ['evil' => 'wolf', 'good' => 'villager', 'label' => 'Lobo'],
        };
    }

    public function start(SocialGame $game): void
    {
        $players = $game->players()->get();
        $config = self::config($game->mode);

        $evilCount = max(1, intdiv($players->count(), 4));
        $shuffled = $players->shuffle();

        $shuffled->take($evilCount)->each(fn (SocialGamePlayer $p) => $p->update(['role' => $config['evil']]));
        $shuffled->skip($evilCount)->each(fn (SocialGamePlayer $p) => $p->update(['role' => $config['good']]));

        $game->update(['status' => 'night', 'day_number' => 1]);
    }

    /**
     * Resolves the current phase if enough required players have acted;
     * `force` resolves with whatever's in regardless — the manual "avanzar"
     * escape hatch a player can always reach for, so one AFK player can
     * never soft-lock the game.
     */
    public function tryResolve(SocialGame $game, bool $force = false): void
    {
        if ($game->status === 'night') {
            $this->tryResolveNight($game, $force);
        } elseif ($game->status === 'day_vote') {
            $this->tryResolveVote($game, $force);
        }
    }

    private function tryResolveNight(SocialGame $game, bool $force): void
    {
        $config = self::config($game->mode);
        $evilAliveCount = $game->players()->where('alive', true)->where('role', $config['evil'])->count();
        $actedCount = SocialGameNightAction::where('social_game_id', $game->id)
            ->where('day_number', $game->day_number)
            ->count();

        if (! $force && $actedCount < $evilAliveCount) {
            return;
        }

        $targetId = $this->tally(
            SocialGameNightAction::where('social_game_id', $game->id)
                ->where('day_number', $game->day_number)
                ->pluck('target_id')
        );

        if ($targetId) {
            $game->players()->where('user_id', $targetId)->update(['alive' => false]);
        }

        $game->update(['status' => 'day_discussion', 'last_death_id' => $targetId]);
        $this->checkWin($game);
    }

    private function tryResolveVote(SocialGame $game, bool $force): void
    {
        $aliveCount = $game->players()->where('alive', true)->count();
        $votedCount = SocialGameVote::where('social_game_id', $game->id)
            ->where('day_number', $game->day_number)
            ->count();

        if (! $force && $votedCount < $aliveCount) {
            return;
        }

        $targetId = $this->tally(
            SocialGameVote::where('social_game_id', $game->id)
                ->where('day_number', $game->day_number)
                ->pluck('target_id')
        );

        $eliminatedRole = null;

        if ($targetId) {
            $player = $game->players()->where('user_id', $targetId)->first();
            if ($player) {
                $player->update(['alive' => false]);
                $eliminatedRole = $player->role;
            }
        }

        $game->update(['last_eliminated_id' => $targetId, 'last_eliminated_role' => $eliminatedRole]);

        if ($this->checkWin($game)) {
            return;
        }

        $game->update(['status' => 'night', 'day_number' => $game->day_number + 1, 'last_death_id' => null]);
    }

    /** Majority target among a list of (possibly-null/"skip") target ids — no majority (or all skipped) resolves to "nobody". */
    private function tally(Collection $targetIds): ?int
    {
        $counts = $targetIds->filter()->countBy();
        if ($counts->isEmpty()) {
            return null;
        }

        $max = $counts->max();
        $top = $counts->filter(fn ($count) => $count === $max)->keys();

        return $top->count() === 1 ? (int) $top->first() : null;
    }

    private function checkWin(SocialGame $game): bool
    {
        $config = self::config($game->mode);
        $alive = $game->players()->where('alive', true)->get();
        $evilAlive = $alive->where('role', $config['evil'])->count();
        $goodAlive = $alive->where('role', $config['good'])->count();

        if ($evilAlive === 0) {
            $game->update(['status' => 'finished', 'winner' => $config['good']]);

            return true;
        }

        if ($evilAlive >= $goodAlive) {
            $game->update(['status' => 'finished', 'winner' => $config['evil']]);

            return true;
        }

        return false;
    }

    /** Safe for everyone — no live roles, no in-progress votes, only what's already public. */
    public function publicState(SocialGame $game): array
    {
        $nicknames = GroupNicknames::map($game->group);
        $config = self::config($game->mode);

        $players = $game->players()->with('user:id,name,avatar_url')->get()->map(function (SocialGamePlayer $p) use ($nicknames, $game) {
            GroupNicknames::attach($p->user, $nicknames);
            $revealRole = $game->status === 'finished' || ! $p->alive;

            return [
                'user_id' => $p->user_id,
                'name' => $p->user->nickname ?: $p->user->name,
                'avatar_url' => $p->user->avatar_url,
                'alive' => $p->alive,
                'role' => $revealRole ? $p->role : null,
            ];
        })->values();

        $actedCount = 0;
        $requiredCount = 0;

        if ($game->status === 'night') {
            $actedCount = SocialGameNightAction::where('social_game_id', $game->id)->where('day_number', $game->day_number)->count();
            $requiredCount = $game->players()->where('alive', true)->where('role', $config['evil'])->count();
        } elseif ($game->status === 'day_vote') {
            $actedCount = SocialGameVote::where('social_game_id', $game->id)->where('day_number', $game->day_number)->count();
            $requiredCount = $game->players()->where('alive', true)->count();
        }

        return [
            'id' => $game->id,
            'mode' => $game->mode,
            'label' => $config['label'],
            'evil_label' => ucfirst($config['evil']),
            'good_label' => ucfirst($config['good']),
            'status' => $game->status,
            'day_number' => $game->day_number,
            'winner' => $game->winner,
            'players' => $players,
            'last_death' => $game->last_death_id ? [
                'user_id' => $game->last_death_id,
                'name' => $nicknames[$game->last_death_id] ?? $game->lastDeath?->name,
            ] : null,
            'last_eliminated' => $game->last_eliminated_id ? [
                'user_id' => $game->last_eliminated_id,
                'name' => $nicknames[$game->last_eliminated_id] ?? $game->lastEliminated?->name,
                'role' => $game->last_eliminated_role,
            ] : null,
            'acted_count' => $actedCount,
            'required_count' => $requiredCount,
        ];
    }

    public function broadcast(SocialGame $game): void
    {
        broadcast(new SocialGameUpdated($game->group_id, $this->publicState($game->fresh())));
    }
}
