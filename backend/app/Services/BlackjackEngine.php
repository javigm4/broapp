<?php

namespace App\Services;

/**
 * Pure card-game rules — deterministic, no external calls. Karma is a real
 * wager here, so every draw happens server-side against a deck stored on
 * the BlackjackGame row; this class never touches the database itself.
 */
class BlackjackEngine
{
    private const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
    private const SUITS = ['S', 'H', 'D', 'C'];

    /**
     * @return array<int, string> a freshly shuffled 52-card deck, e.g. "10H", "AS", "KD".
     *
     * Fisher-Yates by hand, drawing from random_int() (the OS CSPRNG) on
     * every swap, rather than PHP's shuffle() — which reseeds its internal
     * Mersenne Twister once per request. Under concurrent play (several
     * players dealing within the same second, exactly the multiplayer/solo
     * case reported), requests landing close together can start from
     * correlated seeds and shuffle() can hand out identical or
     * near-identical decks. random_int() has no seed to collide — it reads
     * fresh entropy on every single call — so this can't happen here.
     */
    public function freshDeck(): array
    {
        $deck = [];
        foreach (self::SUITS as $suit) {
            foreach (self::RANKS as $rank) {
                $deck[] = $rank.$suit;
            }
        }

        for ($i = count($deck) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$deck[$i], $deck[$j]] = [$deck[$j], $deck[$i]];
        }

        return $deck;
    }

    /** Pops (and returns) the top card, mutating the deck passed in by reference. */
    public function draw(array &$deck): string
    {
        return array_shift($deck);
    }

    /** Best total for a hand — aces count as 11 unless that would bust, then as 1. */
    public function handValue(array $cards): int
    {
        $total = 0;
        $aces = 0;

        foreach ($cards as $card) {
            $rank = substr($card, 0, -1);

            if ($rank === 'A') {
                $aces++;
                $total += 11;
            } elseif (in_array($rank, ['J', 'Q', 'K'], true)) {
                $total += 10;
            } else {
                $total += (int) $rank;
            }
        }

        while ($total > 21 && $aces > 0) {
            $total -= 10;
            $aces--;
        }

        return $total;
    }

    public function isBlackjack(array $cards): bool
    {
        return count($cards) === 2 && $this->handValue($cards) === 21;
    }

    public function isBust(array $cards): bool
    {
        return $this->handValue($cards) > 21;
    }

    /** Dealer hits until 17 or more (stands on all 17s), mutating both arguments in place. */
    public function playDealer(array &$dealerCards, array &$deck): void
    {
        while ($this->handValue($dealerCards) < 17) {
            $dealerCards[] = $this->draw($deck);
        }
    }

    /**
     * The single source of truth for how a finished hand pays out against a
     * finished dealer hand — used by both solo play and the multiplayer
     * table so a payout bug can't exist in one and not the other.
     *
     * @return array{outcome: string, payout: int} payout is the TOTAL returned on the bet (0 on a loss), not net profit.
     */
    public function outcomeFor(array $playerCards, array $dealerCards, int $bet): array
    {
        if ($this->isBust($playerCards)) {
            return ['outcome' => 'lose', 'payout' => 0];
        }

        if ($this->isBlackjack($playerCards)) {
            $dealerBlackjack = $this->isBlackjack($dealerCards);

            return $dealerBlackjack
                ? ['outcome' => 'push', 'payout' => $bet]
                : ['outcome' => 'blackjack', 'payout' => $bet + (int) floor($bet * 1.5)];
        }

        if ($this->isBust($dealerCards)) {
            return ['outcome' => 'win', 'payout' => $bet * 2];
        }

        $playerValue = $this->handValue($playerCards);
        $dealerValue = $this->handValue($dealerCards);

        if ($playerValue > $dealerValue) {
            return ['outcome' => 'win', 'payout' => $bet * 2];
        }

        if ($playerValue < $dealerValue) {
            return ['outcome' => 'lose', 'payout' => 0];
        }

        return ['outcome' => 'push', 'payout' => $bet];
    }
}
