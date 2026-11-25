<?php

namespace App\Http\Controllers\Api;

use App\Events\CheckersGameUpdated;
use App\Http\Controllers\Controller;
use App\Models\CheckersGame;
use App\Models\Group;
use App\Services\CheckersAi;
use App\Services\CheckersEngine;
use App\Services\EventLogger;
use App\Support\CheckersPresenter;
use App\Support\GroupNicknames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CheckersController extends Controller
{
    public const WINNER_KARMA = 5;
    public const TURN_SECONDS = 60;

    /** Below this many total moves, a finished game is treated as an instant resign/bail and pays nothing — blocks the "join then resign immediately" karma-farm loop. */
    private const MIN_MOVES_FOR_REWARD = 6;

    /** Hard daily backstop per winner, regardless of how a would-be farmer routes around the move-count guard (alt accounts, etc). */
    private const MAX_DAILY_WINS_REWARDED = 15;

    public function __construct(
        private CheckersEngine $engine,
        private CheckersAi $ai,
        private CheckersPresenter $presenter,
        private EventLogger $events
    ) {}

    /** The caller's own game (searching or active), if any. */
    public function mine(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $game = CheckersGame::where('group_id', $group->id)
            ->where(fn ($q) => $q->where('player1_id', $request->user()->id)->orWhere('player2_id', $request->user()->id))
            ->whereIn('status', ['searching', 'active'])
            ->latest()
            ->first();

        if ($game) {
            $game = $this->resolveIfTimedOut($game);
        }

        return response()->json(['game' => $game ? $this->presenter->present($game) : null]);
    }

    /** Other members' open searches this player could join. */
    public function open(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $nicknames = GroupNicknames::map($group);

        $games = CheckersGame::where('group_id', $group->id)
            ->where('status', 'searching')
            ->where('player1_id', '!=', $request->user()->id)
            ->with('player1:id,name,avatar_url')
            ->latest()
            ->get()
            ->map(function (CheckersGame $g) use ($nicknames) {
                GroupNicknames::attach($g->player1, $nicknames);

                return [
                    'id' => $g->id,
                    'player1' => ['id' => $g->player1->id, 'name' => $g->player1->nickname ?: $g->player1->name, 'avatar_url' => $g->player1->avatar_url],
                ];
            });

        return response()->json(['games' => $games]);
    }

    public function search(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        abort_if($this->alreadyPlaying($group, $request->user()->id), 422, 'Ya tienes una partida en curso o buscando oponente.');

        $game = CheckersGame::create([
            'group_id' => $group->id,
            'player1_id' => $request->user()->id,
            'status' => 'searching',
            'board' => $this->engine->initialBoard(),
        ]);

        $this->events->log('checkers.searching', $request->user(), $group, ['checkers_game_id' => $game->id]);
        $this->broadcast($group->id, $game);

        return response()->json(['game' => $this->presenter->present($game)], 201);
    }

    /** Solo practice against the built-in AI — no matchmaking, starts active immediately. */
    public function playAi(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        abort_if($this->alreadyPlaying($group, $request->user()->id), 422, 'Ya tienes una partida en curso o buscando oponente.');

        $game = CheckersGame::create([
            'group_id' => $group->id,
            'player1_id' => $request->user()->id,
            'player2_id' => null,
            'vs_ai' => true,
            'status' => 'active',
            'board' => $this->engine->initialBoard(),
            'turn' => $request->user()->id,
            'turn_deadline' => now()->addSeconds(self::TURN_SECONDS),
        ]);

        return response()->json(['game' => $this->presenter->present($game)], 201);
    }

    private function alreadyPlaying(Group $group, int $userId): bool
    {
        return CheckersGame::where('group_id', $group->id)
            ->where(fn ($q) => $q->where('player1_id', $userId)->orWhere('player2_id', $userId))
            ->whereIn('status', ['searching', 'active'])
            ->exists();
    }

    public function cancel(Request $request, CheckersGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->player1_id === $request->user()->id && $game->status === 'searching', 403);

        $game->update(['status' => 'finished']);
        $this->broadcast($game->group_id, $game);

        return response()->json(['message' => 'Búsqueda cancelada.']);
    }

    public function join(Request $request, CheckersGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'searching', 422, 'Esta partida ya no está disponible.');
        abort_if($game->player1_id === $request->user()->id, 422, 'No puedes unirte a tu propia búsqueda.');

        $game->update([
            'player2_id' => $request->user()->id,
            'status' => 'active',
            'turn' => $game->player1_id,
            'turn_deadline' => now()->addSeconds(self::TURN_SECONDS),
        ]);
        $game = $game->fresh();
        $this->broadcast($game->group_id, $game);

        return response()->json(['game' => $this->presenter->present($game)]);
    }

    /** Concede immediately — used by the "Rendirse" button and by the app when a player leaves an active game. */
    public function resign(Request $request, CheckersGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        abort_unless($game->status === 'active', 422, 'La partida no está activa.');
        abort_unless(in_array($request->user()->id, [$game->player1_id, $game->player2_id], true), 403);

        $winnerId = $game->player1_id === $request->user()->id ? $game->player2_id : $game->player1_id;
        $this->finish($game, $winnerId);

        return response()->json(['game' => $this->presenter->present($game->fresh())]);
    }

    public function move(Request $request, CheckersGame $game): JsonResponse
    {
        $this->authorize('view', $game->group);
        $game = $this->resolveIfTimedOut($game);
        abort_unless($game->status === 'active', 422, 'La partida no está activa.');
        abort_unless($game->turn === $request->user()->id, 403, 'No es tu turno.');

        $data = $request->validate([
            'from' => ['required', 'array', 'size:2'],
            'from.*' => ['integer', 'min:0', 'max:7'],
            'to' => ['required', 'array', 'size:2'],
            'to.*' => ['integer', 'min:0', 'max:7'],
        ]);

        $player = $game->player1_id === $request->user()->id ? 1 : 2;
        $board = $game->board;

        $legal = $this->engine->legalMovesForPlayer($board, $player, $game->must_continue_from);
        $match = (new Collection($legal))->first(
            fn (array $m) => $m['from'] === $data['from'] && $m['to'] === $data['to']
        );
        abort_unless($match, 422, 'Movimiento no válido.');

        $piece = $board[$match['from'][0]][$match['from'][1]];
        $wasMan = ! $this->engine->isKingPiece($piece);
        $this->engine->applyMove($board, $match);
        [$tr, $tc] = $match['to'];
        $promoted = $wasMan && $this->engine->isKingPiece($board[$tr][$tc]);
        $game->moves_made++;

        $mustContinue = null;
        if ($match['capture'] && ! $promoted) {
            $further = array_filter($this->engine->legalMovesForPiece($board, $tr, $tc), fn (array $m) => $m['capture']);
            if (count($further) > 0) {
                $mustContinue = $match['to'];
            }
        }

        $opponentPlayerNum = $player === 1 ? 2 : 1;
        $opponentId = $player === 1 ? $game->player2_id : $game->player1_id;

        if ($this->isDefeated($board, $opponentPlayerNum, $mustContinue === null)) {
            $game->board = $board;
            $this->finish($game, $request->user()->id);

            return response()->json(['game' => $this->presenter->present($game->fresh())]);
        }

        if ($mustContinue) {
            $game->board = $board;
            $game->must_continue_from = $mustContinue;
            $game->turn_deadline = now()->addSeconds(self::TURN_SECONDS);
            $game->save();
            $game = $game->fresh();
            $this->broadcast($game->group_id, $game);

            return response()->json(['game' => $this->presenter->present($game)]);
        }

        $game->board = $board;
        $game->must_continue_from = null;

        if ($game->vs_ai) {
            $this->ai->playTurn($board, $opponentPlayerNum);
            $game->board = $board;

            if ($this->isDefeated($board, $player, true)) {
                // AI won — no user to credit as winner.
                $this->finish($game, null);

                return response()->json(['game' => $this->presenter->present($game->fresh())]);
            }

            $game->turn = $game->player1_id;
        } else {
            $game->turn = $opponentId;
        }

        $game->turn_deadline = now()->addSeconds(self::TURN_SECONDS);
        $game->save();
        $game = $game->fresh();
        $this->broadcast($game->group_id, $game);

        return response()->json(['game' => $this->presenter->present($game)]);
    }

    private function isDefeated(array $board, int $playerNum, bool $turnIsPassingToThem): bool
    {
        if ($this->engine->countPieces($board, $playerNum) === 0) {
            return true;
        }

        return $turnIsPassingToThem && ! $this->engine->hasAnyMoves($board, $playerNum);
    }

    /** Closes the game as a win for $winnerId (null when the AI wins — nobody to credit). */
    private function finish(CheckersGame $game, ?int $winnerId): void
    {
        $game->status = 'finished';
        $game->winner_id = $winnerId;
        $game->must_continue_from = null;
        $game->turn = null;
        $game->turn_deadline = null;
        $game->save();

        if ($winnerId && $this->rewardEligible($game, $winnerId)) {
            $membership = $game->group->memberships()->where('user_id', $winnerId)->first();
            $membership?->increment('karma_points', self::WINNER_KARMA);
        }

        $game = $game->fresh();
        $this->broadcast($game->group_id, $game);
    }

    /**
     * Practice games against the AI never pay out. A real win only pays if the game went on long
     * enough to not be a "join then resign instantly" farm, and the winner hasn't already hit
     * today's reward cap — both guards exist purely to stop karma-farming via collusion/alt accounts.
     */
    private function rewardEligible(CheckersGame $game, int $winnerId): bool
    {
        if ($game->vs_ai) {
            return false;
        }

        if ($game->moves_made < self::MIN_MOVES_FOR_REWARD) {
            return false;
        }

        // $game is already saved as 'finished' by this point, so exclude it and count only EARLIER
        // rewarded wins today — this keeps the cap at exactly MAX_DAILY_WINS_REWARDED, not one short.
        $priorWinsToday = CheckersGame::where('group_id', $game->group_id)
            ->where('id', '!=', $game->id)
            ->where('winner_id', $winnerId)
            ->where('vs_ai', false)
            ->where('moves_made', '>=', self::MIN_MOVES_FOR_REWARD)
            ->where('updated_at', '>=', now()->startOfDay())
            ->count();

        return $priorWinsToday < self::MAX_DAILY_WINS_REWARDED;
    }

    /** If this game's turn clock ran out before anyone acted, close it now as a win for the other player. */
    private function resolveIfTimedOut(CheckersGame $game): CheckersGame
    {
        if ($game->status !== 'active' || ! $game->turn_deadline || ! $game->turn_deadline->isPast()) {
            return $game;
        }

        $timedOutPlayerId = $game->turn;
        $winnerId = $game->player1_id === $timedOutPlayerId ? $game->player2_id : $game->player1_id;
        $this->finish($game, $winnerId);

        return $game->fresh();
    }

    private function broadcast(int $groupId, CheckersGame $game): void
    {
        broadcast(new CheckersGameUpdated($groupId, $this->presenter->present($game)));
    }
}
