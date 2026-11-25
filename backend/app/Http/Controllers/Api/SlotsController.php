<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\SlotsEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SlotsController extends Controller
{
    public function __construct(private SlotsEngine $engine) {}

    /**
     * One shot, no persisted state — like Roulette, a spin is
     * bet -> resolve -> pay out in a single request. The frontend animates
     * the reels purely for show, landing on the symbols this endpoint
     * already decided.
     */
    public function spin(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $data = $request->validate([
            'bet' => ['required', 'integer', 'min:1', 'max:'.config('broapp.slots_max_bet')],
        ]);

        $userId = $request->user()->id;

        return DB::transaction(function () use ($data, $group, $userId) {
            // Row lock for the duration of the transaction so two concurrent spins can't
            // both read the same stale balance and both get deducted.
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            if ($membership->karma_points < $data['bet']) {
                return response()->json(['message' => 'No tienes suficiente karma para esa apuesta.'], 422);
            }

            $reels = $this->engine->spin();
            $result = $this->engine->payoutFor($reels, $data['bet']);

            $membership->decrement('karma_points', $data['bet']);
            if ($result['payout'] > 0) {
                $membership->increment('karma_points', $result['payout']);
            }

            return response()->json([
                'reels' => $reels,
                'outcome' => $result['outcome'],
                'symbol' => $result['symbol'],
                'multiplier' => $result['multiplier'],
                'bet' => $data['bet'],
                'payout' => $result['payout'],
                'net' => $result['payout'] - $data['bet'],
                'karma_points' => $membership->fresh()->karma_points,
            ]);
        });
    }
}
