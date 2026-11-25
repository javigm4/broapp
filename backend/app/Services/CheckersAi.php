<?php

namespace App\Services;

/**
 * A minimax (alpha-beta) opponent for solo Damas practice — depth 4 plies,
 * material + light positional evaluation. Strong enough to punish careless
 * play without needing a real opponent online.
 */
class CheckersAi
{
    private const DEPTH = 4;

    public function __construct(private CheckersEngine $engine) {}

    /** Plays the AI's entire turn (including any forced multi-jump chain) on $board in place. */
    public function playTurn(array &$board, int $aiPlayer): void
    {
        $restrict = null;

        while (true) {
            $moves = $this->engine->legalMovesForPlayer($board, $aiPlayer, $restrict);
            if (empty($moves)) {
                return;
            }

            $move = $this->pickMove($board, $aiPlayer, $moves);
            $piece = $board[$move['from'][0]][$move['from'][1]];
            $wasMan = ! $this->engine->isKingPiece($piece);

            $this->engine->applyMove($board, $move);
            [$tr, $tc] = $move['to'];
            $promoted = $wasMan && $this->engine->isKingPiece($board[$tr][$tc]);

            if (! $move['capture'] || $promoted) {
                return;
            }

            $further = array_filter($this->engine->legalMovesForPiece($board, $tr, $tc), fn (array $m) => $m['capture']);
            if (empty($further)) {
                return;
            }

            $restrict = [$tr, $tc];
        }
    }

    private function pickMove(array $board, int $aiPlayer, array $moves): array
    {
        $opponent = $aiPlayer === 1 ? 2 : 1;
        $best = -INF;
        $bestMoves = [];

        foreach ($moves as $move) {
            $next = $board;
            $this->engine->applyMove($next, $move);
            $score = $this->minimax($next, $opponent, self::DEPTH - 1, -INF, INF, $aiPlayer);

            if ($score > $best) {
                $best = $score;
                $bestMoves = [$move];
            } elseif ($score === $best) {
                $bestMoves[] = $move;
            }
        }

        return $bestMoves[array_rand($bestMoves)];
    }

    private function minimax(array $board, int $turnPlayer, int $depth, float $alpha, float $beta, int $aiPlayer): float
    {
        $moves = $this->engine->legalMovesForPlayer($board, $turnPlayer);
        if (empty($moves)) {
            // Whoever is stuck (or out of pieces) loses — a heavy score, biased toward faster wins.
            return $turnPlayer === $aiPlayer ? -500 - $depth : 500 + $depth;
        }

        if ($depth <= 0) {
            return $this->evaluate($board, $aiPlayer);
        }

        $maximizing = $turnPlayer === $aiPlayer;
        $best = $maximizing ? -INF : INF;

        foreach ($moves as $move) {
            $next = $board;
            $piece = $next[$move['from'][0]][$move['from'][1]];
            $wasMan = ! $this->engine->isKingPiece($piece);
            $this->engine->applyMove($next, $move);
            [$tr, $tc] = $move['to'];
            $promoted = $wasMan && $this->engine->isKingPiece($next[$tr][$tc]);

            $samePlayerContinues = false;
            if ($move['capture'] && ! $promoted) {
                $further = array_filter($this->engine->legalMovesForPiece($next, $tr, $tc), fn (array $m) => $m['capture']);
                $samePlayerContinues = ! empty($further);
            }

            $nextTurn = $samePlayerContinues ? $turnPlayer : ($turnPlayer === 1 ? 2 : 1);
            $score = $this->minimax($next, $nextTurn, $depth - 1, $alpha, $beta, $aiPlayer);

            if ($maximizing) {
                $best = max($best, $score);
                $alpha = max($alpha, $best);
            } else {
                $best = min($best, $score);
                $beta = min($beta, $best);
            }

            if ($beta <= $alpha) {
                break;
            }
        }

        return $best;
    }

    private function evaluate(array $board, int $aiPlayer): float
    {
        $score = 0.0;

        foreach ($board as $r => $row) {
            foreach ($row as $piece) {
                if (! $piece) {
                    continue;
                }

                $owner = $this->engine->ownerOf($piece);
                $king = $this->engine->isKingPiece($piece);
                $value = $king ? 3.0 : 1.0 + (($owner === 1 ? 7 - $r : $r) * 0.03);

                $score += $owner === $aiPlayer ? $value : -$value;
            }
        }

        return $score;
    }
}
