<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\SocialGame;
use App\Models\SocialGameNightAction;
use App\Models\SocialGamePlayer;
use App\Models\SocialGameVote;
use App\Services\SocialGameEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialGameController extends Controller
{
    public function __construct(private SocialGameEngine $engine) {}

    /** The group's most recent game (any status) — lets a finished game's result screen stay visible until a new one starts. */
    public function active(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $game = $group->socialGames()->latest()->first();

        return response()->json(['game' => $game ? $this->engine->publicState($game) : null]);
    }

    public function store(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate(['mode' => ['required', 'string', 'in:impostor,werewolf']]);

        $hasActive = $group->socialGames()->where('status', '!=', 'finished')->exists();
        if ($hasActive) {
            return response()->json(['message' => 'Ya hay una partida en curso en este grupo.'], 422);
        }

        $game = SocialGame::create([
            'group_id' => $group->id,
            'created_by' => $request->user()->id,
            'mode' => $data['mode'],
            'status' => 'lobby',
        ]);

        SocialGamePlayer::create(['social_game_id' => $game->id, 'user_id' => $request->user()->id]);

        return response()->json(['game' => $this->engine->publicState($game)], 201);
    }

    public function join(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'lobby', 422, 'Esta partida ya ha empezado.');

        SocialGamePlayer::firstOrCreate(['social_game_id' => $game->id, 'user_id' => $request->user()->id]);

        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }

    public function leave(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'lobby', 422, 'Esta partida ya ha empezado.');

        $game->players()->where('user_id', $request->user()->id)->delete();
        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }

    public function start(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'lobby', 422, 'Esta partida ya ha empezado.');

        $count = $game->players()->count();
        if ($count < SocialGameEngine::MIN_PLAYERS) {
            return response()->json(['message' => 'Hacen falta al menos '.SocialGameEngine::MIN_PLAYERS.' jugadores para empezar.'], 422);
        }

        $this->engine->start($game);
        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }

    /** The caller's own private view — role, whether they still owe an action this phase, etc. Never broadcast. */
    public function me(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);

        $player = $game->players()->where('user_id', $request->user()->id)->first();

        if (! $player) {
            return response()->json(['player' => null]);
        }

        $config = SocialGameEngine::config($game->mode);
        $isEvil = $player->role === $config['evil'];

        $needsNightAction = $game->status === 'night' && $player->alive && $isEvil
            && ! SocialGameNightAction::where('social_game_id', $game->id)
                ->where('day_number', $game->day_number)
                ->where('actor_id', $request->user()->id)
                ->exists();

        $hasVoted = $game->status === 'day_vote' && SocialGameVote::where('social_game_id', $game->id)
            ->where('day_number', $game->day_number)
            ->where('voter_id', $request->user()->id)
            ->exists();

        return response()->json(['player' => [
            'role' => $player->role,
            'is_evil' => $isEvil,
            'alive' => $player->alive,
            'needs_night_action' => $needsNightAction,
            'has_voted' => $hasVoted,
        ]]);
    }

    public function nightAction(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'night', 422, 'No es de noche.');

        $data = $request->validate(['target_id' => ['nullable', 'integer', 'exists:users,id']]);

        $player = $game->players()->where('user_id', $request->user()->id)->firstOrFail();
        $config = SocialGameEngine::config($game->mode);
        abort_unless($player->alive && $player->role === $config['evil'], 403);

        if (! empty($data['target_id'])) {
            $targetAlive = $game->players()->where('user_id', $data['target_id'])->where('alive', true)->exists();
            abort_unless($targetAlive, 422, 'Ese jugador ya no está vivo.');
        }

        SocialGameNightAction::updateOrCreate(
            ['social_game_id' => $game->id, 'day_number' => $game->day_number, 'actor_id' => $request->user()->id],
            ['target_id' => $data['target_id'] ?? null]
        );

        $this->engine->tryResolve($game);
        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }

    public function vote(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'day_vote', 422, 'No es momento de votar.');

        $data = $request->validate(['target_id' => ['nullable', 'integer', 'exists:users,id']]);

        $player = $game->players()->where('user_id', $request->user()->id)->firstOrFail();
        abort_unless($player->alive, 403);

        if (! empty($data['target_id'])) {
            abort_if((int) $data['target_id'] === $request->user()->id, 422, 'No puedes votarte a ti mismo.');
            $targetAlive = $game->players()->where('user_id', $data['target_id'])->where('alive', true)->exists();
            abort_unless($targetAlive, 422, 'Ese jugador ya no está vivo.');
        }

        SocialGameVote::updateOrCreate(
            ['social_game_id' => $game->id, 'day_number' => $game->day_number, 'voter_id' => $request->user()->id],
            ['target_id' => $data['target_id'] ?? null]
        );

        $this->engine->tryResolve($game);
        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }

    /** Manual escape hatch — moves discussion to a vote, or force-resolves night/vote with whatever's in so far. Never soft-locks on an AFK player. */
    public function advance(Request $request, SocialGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);

        $player = $game->players()->where('user_id', $request->user()->id)->where('alive', true)->first();
        abort_unless($player, 403);

        if ($game->status === 'day_discussion') {
            $game->update(['status' => 'day_vote']);
        } else {
            $this->engine->tryResolve($game, force: true);
        }

        $this->engine->broadcast($game);

        return response()->json(['game' => $this->engine->publicState($game->fresh())]);
    }
}
