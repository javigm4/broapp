<?php

namespace App\Support;

use App\Models\CheckersGame;
use App\Services\CheckersEngine;

/**
 * Builds the public JSON shape for a Damas game — shared by the controller
 * (HTTP responses + realtime broadcasts) and the timeout-sweep command
 * (which also needs to broadcast after closing an abandoned game).
 */
class CheckersPresenter
{
    public function __construct(private CheckersEngine $engine) {}

    public function present(CheckersGame $game): array
    {
        $nicknames = GroupNicknames::map($game->group);
        $player1 = $game->player1;
        GroupNicknames::attach($player1, $nicknames);

        $player2 = null;
        if ($game->vs_ai) {
            $player2 = ['id' => 0, 'name' => 'IA', 'avatar_url' => null];
        } elseif ($game->player2) {
            $p2 = $game->player2;
            GroupNicknames::attach($p2, $nicknames);
            $player2 = ['id' => $p2->id, 'name' => $p2->nickname ?: $p2->name, 'avatar_url' => $p2->avatar_url];
        }

        $legalMoves = [];
        if ($game->status === 'active' && $game->turn) {
            $turnPlayerNum = $game->player1_id === $game->turn ? 1 : 2;
            $legalMoves = $this->engine->legalMovesForPlayer($game->board, $turnPlayerNum, $game->must_continue_from);
        }

        return [
            'id' => $game->id,
            'status' => $game->status,
            'board' => $game->board,
            'turn' => $game->turn,
            'turn_deadline' => $game->turn_deadline?->toIso8601String(),
            'must_continue_from' => $game->must_continue_from,
            'winner_id' => $game->winner_id,
            'vs_ai' => (bool) $game->vs_ai,
            'legal_moves' => array_values($legalMoves),
            'player1' => ['id' => $player1->id, 'name' => $player1->nickname ?: $player1->name, 'avatar_url' => $player1->avatar_url],
            'player2' => $player2,
        ];
    }
}
