<?php

namespace App\Console\Commands;

use App\Events\CheckersGameUpdated;
use App\Http\Controllers\Api\CheckersController;
use App\Models\CheckersGame;
use App\Support\CheckersPresenter;
use Illuminate\Console\Command;

/**
 * Backstop for Damas turn clocks: if nobody ever polls or moves in a game
 * whose deadline has already passed (the lazy check in
 * CheckersController::resolveIfTimedOut only fires when someone hits the
 * API), this proactively closes it and broadcasts the result so the
 * waiting player doesn't have to do anything to see the win.
 */
class SweepCheckersTimeouts extends Command
{
    protected $signature = 'checkers:sweep-timeouts';

    protected $description = 'Finish any active Damas game whose turn deadline has passed, awarding the win to the other player';

    public function __construct(private CheckersPresenter $presenter)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $expired = CheckersGame::where('status', 'active')
            ->whereNotNull('turn_deadline')
            ->where('turn_deadline', '<', now())
            ->get();

        foreach ($expired as $game) {
            $timedOutPlayerId = $game->turn;
            $winnerId = $game->player1_id === $timedOutPlayerId ? $game->player2_id : $game->player1_id;

            $game->status = 'finished';
            $game->winner_id = $winnerId;
            $game->must_continue_from = null;
            $game->turn = null;
            $game->turn_deadline = null;
            $game->save();

            if ($winnerId) {
                $membership = $game->group->memberships()->where('user_id', $winnerId)->first();
                $membership?->increment('karma_points', CheckersController::WINNER_KARMA);
            }

            $game = $game->fresh();
            broadcast(new CheckersGameUpdated($game->group_id, $this->presenter->present($game)));
        }

        $this->info("Cerradas {$expired->count()} partida(s) de Damas por tiempo.");

        return self::SUCCESS;
    }
}
