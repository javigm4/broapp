<?php

namespace App\Services;

/**
 * Classic 3-reel fruit machine — one weighted draw per reel, single payline
 * (the middle row). Calibrated by Monte Carlo simulation to ~87% RTP: most
 * spins land a small pair-payout (keeps it feeling generous), triples are
 * genuinely rare (~8% of spins) and the seven jackpot is a true rarity
 * (~1 in 125,000 spins) so landing one actually means something. Pure
 * logic, no persistence — the controller settles karma and the frontend
 * animates the spin purely for show, landing on the result decided here.
 */
class SlotsEngine
{
    /**
     * weight: relative draw frequency. triple/pair: payout multiplier on
     * the bet (total returned, not net profit) for 3- or 2-in-a-row.
     */
    public const SYMBOLS = [
        'cherry' => ['weight' => 38, 'triple' => 4, 'pair' => 0.5],
        'lemon' => ['weight' => 27, 'triple' => 6, 'pair' => 0.8],
        'bell' => ['weight' => 17, 'triple' => 10, 'pair' => 1.2],
        'star' => ['weight' => 10, 'triple' => 20, 'pair' => 2],
        'diamond' => ['weight' => 6, 'triple' => 45, 'pair' => 4],
        'seven' => ['weight' => 2, 'triple' => 150, 'pair' => 8],
    ];

    private const REEL_COUNT = 3;

    /** @return array<int, array{0:string,1:string,2:string}> one strip of 3 symbols per reel — index 1 (the middle) of each is the payline; 0 and 2 are pure decoration so the reel looks like a continuous strip. */
    public function spin(): array
    {
        return array_map(
            fn () => [$this->drawSymbol(), $this->drawSymbol(), $this->drawSymbol()],
            range(1, self::REEL_COUNT)
        );
    }

    public function drawSymbol(): string
    {
        $totalWeight = array_sum(array_column(self::SYMBOLS, 'weight'));
        $roll = random_int(1, $totalWeight);
        $cumulative = 0;

        foreach (self::SYMBOLS as $name => $info) {
            $cumulative += $info['weight'];
            if ($roll <= $cumulative) {
                return $name;
            }
        }

        return array_key_last(self::SYMBOLS);
    }

    /** @return array{outcome: 'triple'|'pair'|'none', symbol: ?string, multiplier: float, payout: int} payout is the TOTAL returned on a win (stake included), 0 on a loss. */
    public function payoutFor(array $reels, int $bet): array
    {
        $line = array_column($reels, 1);
        $counts = array_count_values($line);

        foreach ($counts as $symbol => $count) {
            if ($count === 3) {
                $multiplier = self::SYMBOLS[$symbol]['triple'];

                return ['outcome' => 'triple', 'symbol' => $symbol, 'multiplier' => $multiplier, 'payout' => (int) round($bet * $multiplier)];
            }
        }

        foreach ($counts as $symbol => $count) {
            if ($count === 2) {
                $multiplier = self::SYMBOLS[$symbol]['pair'];

                return ['outcome' => 'pair', 'symbol' => $symbol, 'multiplier' => $multiplier, 'payout' => (int) round($bet * $multiplier)];
            }
        }

        return ['outcome' => 'none', 'symbol' => null, 'multiplier' => 0, 'payout' => 0];
    }
}
