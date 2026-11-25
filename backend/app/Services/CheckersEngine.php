<?php

namespace App\Services;

/**
 * Spanish draughts ("damas españolas") rules — mandatory captures with the
 * "ley de cantidad" (a turn must start along a path that captures the most
 * pieces available this turn). A man only ever moves and captures forward,
 * same two diagonals either way, never backward. Only crowned pieces
 * ("damas") fly: they slide any number of empty squares and capture in any
 * of the 4 diagonal directions, landing on any empty square beyond the
 * captured piece. A man that crowns mid-capture stops there — its turn ends
 * even if the newly-crowned piece could keep capturing.
 *
 * Pure logic, no persistence; the controller owns saving the board.
 *
 * Board: 8x8 array of arrays, row 0 at the top. Cell values: null (empty),
 * 'r'/'R' (player 1 man/king), 'b'/'B' (player 2 man/king). Player 1 starts
 * at the bottom (rows 5-7) and moves up toward row 0; player 2 starts at the
 * top (rows 0-2) and moves down toward row 7.
 */
class CheckersEngine
{
    private const DIRECTIONS = [[-1, -1], [-1, 1], [1, -1], [1, 1]];

    /** @return array<int, array<int, string|null>> */
    public function initialBoard(): array
    {
        $board = array_fill(0, 8, array_fill(0, 8, null));

        for ($row = 0; $row < 3; $row++) {
            for ($col = 0; $col < 8; $col++) {
                if (($row + $col) % 2 === 1) {
                    $board[$row][$col] = 'b';
                }
            }
        }

        for ($row = 5; $row < 8; $row++) {
            for ($col = 0; $col < 8; $col++) {
                if (($row + $col) % 2 === 1) {
                    $board[$row][$col] = 'r';
                }
            }
        }

        return $board;
    }

    public function ownerOf(string $piece): int
    {
        return in_array($piece, ['r', 'R'], true) ? 1 : 2;
    }

    public function isKingPiece(string $piece): bool
    {
        return in_array($piece, ['R', 'B'], true);
    }

    private function isOpponent(string $piece, int $player): bool
    {
        return $this->ownerOf($piece) !== $player;
    }

    private function inBounds(int $r, int $c): bool
    {
        return $r >= 0 && $r < 8 && $c >= 0 && $c < 8;
    }

    /**
     * Every legal move for a single piece: forward-only slides for a man
     * (any-direction flying slides for a king), plus captures in all 4
     * diagonal directions (adjacent-only for a man, at-range for a king,
     * which may then land on any empty square past the captured piece).
     *
     * @return array<int, array{from: array{0:int,1:int}, to: array{0:int,1:int}, capture: bool, capturedPos: ?array}>
     */
    public function legalMovesForPiece(array $board, int $r, int $c): array
    {
        $piece = $board[$r][$c] ?? null;
        if (! $piece) {
            return [];
        }

        $player = $this->ownerOf($piece);
        $king = $this->isKingPiece($piece);
        $moves = [];

        $moveDirs = $king ? self::DIRECTIONS : ($player === 1 ? [[-1, -1], [-1, 1]] : [[1, -1], [1, 1]]);
        foreach ($moveDirs as [$dr, $dc]) {
            $tr = $r + $dr;
            $tc = $c + $dc;
            while ($this->inBounds($tr, $tc) && ($board[$tr][$tc] ?? null) === null) {
                $moves[] = ['from' => [$r, $c], 'to' => [$tr, $tc], 'capture' => false, 'capturedPos' => null];
                if (! $king) {
                    break;
                }
                $tr += $dr;
                $tc += $dc;
            }
        }

        foreach ($moveDirs as [$dr, $dc]) {
            $tr = $r + $dr;
            $tc = $c + $dc;

            while ($king && $this->inBounds($tr, $tc) && ($board[$tr][$tc] ?? null) === null) {
                $tr += $dr;
                $tc += $dc;
            }

            if (! $this->inBounds($tr, $tc)) {
                continue;
            }

            $occupant = $board[$tr][$tc] ?? null;
            if ($occupant === null || ! $this->isOpponent($occupant, $player)) {
                continue;
            }

            $lr = $tr + $dr;
            $lc = $tc + $dc;
            while ($this->inBounds($lr, $lc) && ($board[$lr][$lc] ?? null) === null) {
                $moves[] = ['from' => [$r, $c], 'to' => [$lr, $lc], 'capture' => true, 'capturedPos' => [$tr, $tc]];
                if (! $king) {
                    break;
                }
                $lr += $dr;
                $lc += $dc;
            }
        }

        return $moves;
    }

    /**
     * Every legal move for a player this turn. If ANY of their pieces has a
     * capture available, only captures are returned (mandatory-capture
     * rule); and if this is the start of the turn (no $restrictToPiece —
     * i.e. not mid multi-jump), those captures are further narrowed to the
     * ones that open onto the single longest capture sequence available
     * ("ley de cantidad"). Pass $restrictToPiece to limit to one piece
     * (mid multi-jump chain), where any of its available captures is legal
     * to continue with.
     *
     * @return array<int, array{from: array, to: array, capture: bool, capturedPos: ?array}>
     */
    public function legalMovesForPlayer(array $board, int $player, ?array $restrictToPiece = null): array
    {
        $all = [];
        $hasCapture = false;

        for ($r = 0; $r < 8; $r++) {
            for ($c = 0; $c < 8; $c++) {
                $piece = $board[$r][$c] ?? null;
                if (! $piece || $this->ownerOf($piece) !== $player) {
                    continue;
                }
                if ($restrictToPiece && ($restrictToPiece[0] !== $r || $restrictToPiece[1] !== $c)) {
                    continue;
                }

                foreach ($this->legalMovesForPiece($board, $r, $c) as $move) {
                    $all[] = $move;
                    if ($move['capture']) {
                        $hasCapture = true;
                    }
                }
            }
        }

        if (! $hasCapture) {
            return $all;
        }

        $captureMoves = array_values(array_filter($all, fn (array $m) => $m['capture']));

        if ($restrictToPiece !== null) {
            return $captureMoves;
        }

        $totals = [];
        foreach ($captureMoves as $i => $move) {
            $totals[$i] = 1 + $this->furtherCaptureCount($board, $move);
        }

        $globalMax = max($totals);

        return array_values(array_filter(
            $captureMoves,
            fn (array $move, int $i) => $totals[$i] === $globalMax,
            ARRAY_FILTER_USE_BOTH
        ));
    }

    /** How many more captures are reachable after $move, following the best continuation (0 if none, or if $move just crowned a man — a fresh crowning always ends the turn). */
    private function furtherCaptureCount(array $board, array $move): int
    {
        $piece = $board[$move['from'][0]][$move['from'][1]];
        $wasMan = ! $this->isKingPiece($piece);

        $this->applyMove($board, $move);
        [$tr, $tc] = $move['to'];

        if ($wasMan && $this->isKingPiece($board[$tr][$tc])) {
            return 0;
        }

        return $this->maxCaptureCount($board, $tr, $tc);
    }

    /** The most additional captures reachable by continuing this piece's own chain from its current spot. */
    private function maxCaptureCount(array $board, int $r, int $c): int
    {
        $captures = array_filter($this->legalMovesForPiece($board, $r, $c), fn (array $m) => $m['capture']);
        if (empty($captures)) {
            return 0;
        }

        $best = 0;
        foreach ($captures as $move) {
            $best = max($best, 1 + $this->furtherCaptureCount($board, $move));
        }

        return $best;
    }

    public function applyMove(array &$board, array $move): void
    {
        [$fr, $fc] = $move['from'];
        [$tr, $tc] = $move['to'];
        $piece = $board[$fr][$fc];
        $board[$fr][$fc] = null;

        if ($piece === 'r' && $tr === 0) {
            $piece = 'R';
        } elseif ($piece === 'b' && $tr === 7) {
            $piece = 'B';
        }

        $board[$tr][$tc] = $piece;

        if ($move['capture']) {
            [$cr, $cc] = $move['capturedPos'];
            $board[$cr][$cc] = null;
        }
    }

    public function countPieces(array $board, int $player): int
    {
        $count = 0;
        foreach ($board as $row) {
            foreach ($row as $cell) {
                if ($cell && $this->ownerOf($cell) === $player) {
                    $count++;
                }
            }
        }

        return $count;
    }

    public function hasAnyMoves(array $board, int $player): bool
    {
        return count($this->legalMovesForPlayer($board, $player)) > 0;
    }
}
