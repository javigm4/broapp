<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouletteController extends Controller
{
    /** European wheel: numbers 1-36 not in this list are black; 0 is green. */
    private const RED_NUMBERS = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

    private const BET_TYPES = [
        'straight', 'split', 'red', 'black', 'even', 'odd', 'low', 'high',
        'dozen1', 'dozen2', 'dozen3', 'col1', 'col2', 'col3',
    ];

    /**
     * One shot, no persisted state — unlike Blackjack there's no player
     * decision mid-round, so a spin is bet -> resolve -> pay out, all in a
     * single request. The frontend animates the wheel purely for show,
     * landing on the number this endpoint already decided.
     */
    public function spin(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'bets' => ['required', 'array', 'min:1', 'max:60'],
            'bets.*.type' => ['required', 'string', 'in:'.implode(',', self::BET_TYPES)],
            'bets.*.amount' => ['required', 'integer', 'min:1'],
            'bets.*.number' => ['nullable', 'integer', 'min:0', 'max:36'],
            'bets.*.numbers' => ['nullable', 'array', 'size:2'],
            'bets.*.numbers.*' => ['integer', 'min:1', 'max:36'],
        ]);

        foreach ($data['bets'] as $bet) {
            if ($bet['type'] === 'straight' && ! isset($bet['number'])) {
                return response()->json(['message' => 'Falta el número para una apuesta directa.'], 422);
            }
            if ($bet['type'] === 'split' && (! isset($bet['numbers']) || ! $this->isValidSplit($bet['numbers'][0], $bet['numbers'][1]))) {
                return response()->json(['message' => 'Apuesta a caballo inválida.'], 422);
            }
        }

        $totalWager = array_sum(array_column($data['bets'], 'amount'));
        $userId = $request->user()->id;

        return DB::transaction(function () use ($data, $group, $userId, $totalWager) {
            // Locks the membership row for the whole transaction so two concurrent spins from
            // the same user can't both read the same stale balance and both get deducted.
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            if ($membership->karma_points < $totalWager) {
                return response()->json(['message' => 'No tienes suficiente karma para esas apuestas.'], 422);
            }

            $resultNumber = random_int(0, 36);
            $resultColor = $this->colorFor($resultNumber);

            $totalPayout = 0;
            $settledBets = [];

            foreach ($data['bets'] as $bet) {
                $payout = $this->resolveBet($bet, $resultNumber, $resultColor);
                $totalPayout += $payout;
                $settledBets[] = [
                    'type' => $bet['type'],
                    'amount' => $bet['amount'],
                    'number' => $bet['number'] ?? null,
                    'numbers' => $bet['numbers'] ?? null,
                    'won' => $payout > 0,
                    'payout' => $payout,
                ];
            }

            $membership->decrement('karma_points', $totalWager);
            if ($totalPayout > 0) {
                $membership->increment('karma_points', $totalPayout);
            }

            return response()->json([
                'result_number' => $resultNumber,
                'result_color' => $resultColor,
                'bets' => $settledBets,
                'total_wager' => $totalWager,
                'total_payout' => $totalPayout,
                'net' => $totalPayout - $totalWager,
                'karma_points' => $membership->fresh()->karma_points,
            ]);
        });
    }

    /**
     * A split ("a caballo") bet only makes sense on two numbers that actually
     * share an edge on the betting grid — vertically within the same column
     * of three (e.g. 1-2, 2-3) or horizontally within the same row of twelve
     * (e.g. 1-4, 4-7, ...). Any other pair is rejected even though the payout
     * math wouldn't care, so a tampered request can't submit a bogus pair.
     */
    private function isValidSplit(int $a, int $b): bool
    {
        if ($a === $b || $a < 1 || $a > 36 || $b < 1 || $b > 36) {
            return false;
        }

        $diff = abs($a - $b);

        if ($diff === 1) {
            return min($a, $b) % 3 !== 0;
        }

        return $diff === 3;
    }

    private function colorFor(int $number): string
    {
        if ($number === 0) {
            return 'green';
        }

        return in_array($number, self::RED_NUMBERS, true) ? 'red' : 'black';
    }

    /** Every payout figure returned here is the TOTAL credited back on a win (stake included), 0 on a loss. */
    private function resolveBet(array $bet, int $resultNumber, string $resultColor): int
    {
        $amount = $bet['amount'];

        return match ($bet['type']) {
            'straight' => ($bet['number'] === $resultNumber) ? $amount * 36 : 0,
            'split' => in_array($resultNumber, $bet['numbers'] ?? [], true) ? $amount * 18 : 0,
            'red' => $resultColor === 'red' ? $amount * 2 : 0,
            'black' => $resultColor === 'black' ? $amount * 2 : 0,
            'even' => ($resultNumber !== 0 && $resultNumber % 2 === 0) ? $amount * 2 : 0,
            'odd' => ($resultNumber !== 0 && $resultNumber % 2 === 1) ? $amount * 2 : 0,
            'low' => ($resultNumber >= 1 && $resultNumber <= 18) ? $amount * 2 : 0,
            'high' => ($resultNumber >= 19 && $resultNumber <= 36) ? $amount * 2 : 0,
            'dozen1' => ($resultNumber >= 1 && $resultNumber <= 12) ? $amount * 3 : 0,
            'dozen2' => ($resultNumber >= 13 && $resultNumber <= 24) ? $amount * 3 : 0,
            'dozen3' => ($resultNumber >= 25 && $resultNumber <= 36) ? $amount * 3 : 0,
            'col1' => ($resultNumber !== 0 && $resultNumber % 3 === 1) ? $amount * 3 : 0,
            'col2' => ($resultNumber !== 0 && $resultNumber % 3 === 2) ? $amount * 3 : 0,
            'col3' => ($resultNumber !== 0 && $resultNumber % 3 === 0) ? $amount * 3 : 0,
            default => 0,
        };
    }
}
