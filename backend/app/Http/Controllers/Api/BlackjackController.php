<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlackjackGame;
use App\Models\Group;
use App\Models\GroupMember;
use App\Services\BlackjackEngine;
use App\Services\BlackjackTableQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlackjackController extends Controller
{
    public function __construct(private BlackjackEngine $engine, private BlackjackTableQueue $queue) {}

    /** The caller's hand still in progress for this group, if any — lets the frontend resume it after navigating away. */
    public function active(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);

        $game = BlackjackGame::where('group_id', $group->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'player_turn')
            ->latest()
            ->first();

        return response()->json($this->present($group, $request, $game));
    }

    public function start(Request $request, Group $group): JsonResponse
    {
        $this->authorize('view', $group);
        $this->queue->resolveTimeoutsFor($group);

        $data = $request->validate([
            'bet' => ['required', 'integer', 'min:1', 'max:'.config('broapp.blackjack_max_bet')],
        ]);

        $userId = $request->user()->id;

        // Locking the membership row for this whole section serializes two concurrent `start()`
        // calls from the same user: without it, both could pass the "already playing" / karma
        // checks against stale reads before either had created its game row, opening two hands
        // and decrementing karma twice for one bet.
        $response = DB::transaction(function () use ($request, $group, $data, $userId) {
            $membership = $group->memberships()->where('user_id', $userId)->lockForUpdate()->firstOrFail();

            $alreadyPlaying = BlackjackGame::where('group_id', $group->id)
                ->where('user_id', $userId)
                ->where('status', 'player_turn')
                ->exists();

            if ($alreadyPlaying) {
                return response()->json(['message' => 'Ya tienes una mano en curso.'], 422);
            }

            if ($this->queue->isBlocked($group, $request->user())) {
                return response()->json(['message' => 'Espera tu turno en la mesa.'], 422);
            }

            if ($membership->karma_points < $data['bet']) {
                return response()->json(['message' => 'No tienes suficiente karma para esa apuesta.'], 422);
            }

            $deck = $this->engine->freshDeck();
            $player = [$this->engine->draw($deck), $this->engine->draw($deck)];
            $dealer = [$this->engine->draw($deck), $this->engine->draw($deck)];

            $membership->decrement('karma_points', $data['bet']);

            $game = BlackjackGame::create([
                'group_id' => $group->id,
                'user_id' => $userId,
                'bet' => $data['bet'],
                'deck' => $deck,
                'player_cards' => $player,
                'dealer_cards' => $dealer,
                'status' => 'player_turn',
            ]);

            // A natural 21 ends the round immediately, before the player can act
            // — no further dealer draws (matches real table rules).
            if ($this->engine->isBlackjack($player)) {
                $this->settle($game, $membership);
            } else {
                // Still their turn to decide hit/stand next — give them a fresh 20s for that decision.
                $this->queue->refreshDeadline($group, $userId);
            }

            return response()->json($this->present($group, $request, $game->fresh()));
        });

        // Broadcast only after the transaction has actually committed, and only on the success
        // path — otherwise a fast queue worker could pick up the broadcast and read the game row
        // before this transaction's writes are visible outside it.
        if ($response->getStatusCode() === 200) {
            $this->queue->broadcastHand($group, $userId);
        }

        return $response;
    }

    public function hit(Request $request, BlackjackGame $game): JsonResponse
    {
        $this->queue->resolveTimeoutsFor($game->group);
        $this->authorizeOwn($request, $game);

        $deck = $game->deck;
        $playerCards = $game->player_cards;
        $playerCards[] = $this->engine->draw($deck);

        $game->update(['deck' => $deck, 'player_cards' => $playerCards]);

        if ($this->engine->isBust($playerCards)) {
            $membership = $game->group->memberships()->where('user_id', $request->user()->id)->firstOrFail();
            $this->settle($game, $membership);
        } else {
            $this->queue->refreshDeadline($game->group, $request->user()->id);
        }

        $this->queue->broadcastHand($game->group, $request->user()->id);

        return response()->json($this->present($game->group, $request, $game->fresh()));
    }

    public function stand(Request $request, BlackjackGame $game): JsonResponse
    {
        $this->queue->resolveTimeoutsFor($game->group);
        $this->authorizeOwn($request, $game);

        $membership = $game->group->memberships()->where('user_id', $request->user()->id)->firstOrFail();
        $this->settle($game, $membership, playDealer: true);

        $this->queue->broadcastHand($game->group, $request->user()->id);

        return response()->json($this->present($game->group, $request, $game->fresh()));
    }

    private function authorizeOwn(Request $request, BlackjackGame $game): void
    {
        abort_unless($game->user_id === $request->user()->id, 403);
        abort_if($game->status !== 'player_turn', 422, 'Esta mano ya ha terminado.');
    }

    private function settle(BlackjackGame $game, GroupMember $membership, bool $playDealer = false): void
    {
        $deck = $game->deck;
        $dealerCards = $game->dealer_cards;
        $playerCards = $game->player_cards;

        if (! $this->engine->isBust($playerCards) && $playDealer) {
            $this->engine->playDealer($dealerCards, $deck);
        }

        ['outcome' => $outcome, 'payout' => $payout] = $this->engine->outcomeFor($playerCards, $dealerCards, $game->bet);

        if ($payout > 0) {
            $membership->increment('karma_points', $payout);
        }

        $game->update([
            'deck' => $deck,
            'dealer_cards' => $dealerCards,
            'status' => 'finished',
            'outcome' => $outcome,
            'payout' => $payout - $game->bet,
        ]);

        // Show spectators the final hand (bust, stand, whatever it was) *before* handing the table off — otherwise release() reassigns active_user_id first and the finishing player's own broadcast below becomes a no-op, so nobody watching ever sees how the hand actually ended.
        $this->queue->broadcastHand($game->group, $game->user_id);

        // If this hand was played at the shared table, free it up for whoever's next in line.
        $this->queue->release($game->group, $game->user_id);
    }

    private function present(Group $group, Request $request, ?BlackjackGame $game): array
    {
        $karmaPoints = $group->memberships()->where('user_id', $request->user()->id)->value('karma_points');

        if (! $game) {
            return ['game' => null, 'karma_points' => $karmaPoints];
        }

        $hideDealerHole = $game->status === 'player_turn';
        $dealerCards = $hideDealerHole ? [$game->dealer_cards[0]] : $game->dealer_cards;

        return [
            'game' => [
                'id' => $game->id,
                'bet' => $game->bet,
                'status' => $game->status,
                'outcome' => $game->outcome,
                'payout' => $game->payout,
                'player_cards' => $game->player_cards,
                'player_value' => $this->engine->handValue($game->player_cards),
                'dealer_cards' => $dealerCards,
                'dealer_value' => $hideDealerHole ? null : $this->engine->handValue($game->dealer_cards),
            ],
            'karma_points' => $karmaPoints,
        ];
    }
}
