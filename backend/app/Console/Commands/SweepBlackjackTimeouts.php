<?php

namespace App\Console\Commands;

use App\Models\BlackjackLobby;
use App\Services\BlackjackTableQueue;
use Illuminate\Console\Command;

/**
 * Backstop for the Blackjack table's 20s turn clock: if nobody ever polls
 * or acts on a lobby whose deadline has already passed (the lazy check in
 * BlackjackTableQueue::resolveIfTimedOut only fires when someone hits the
 * API), this proactively kicks the AFK player and hands the table to
 * whoever's next, so a player who went quiet isn't stuck blocking the
 * queue until someone else happens to check.
 */
class SweepBlackjackTimeouts extends Command
{
    protected $signature = 'blackjack:sweep-timeouts';

    protected $description = "Kick any Blackjack table's active player whose 20s turn clock has expired, handing the table to the next in line";

    public function __construct(private BlackjackTableQueue $queue)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $expired = BlackjackLobby::whereNotNull('active_user_id')
            ->whereNotNull('turn_deadline')
            ->where('turn_deadline', '<', now())
            ->get();

        foreach ($expired as $lobby) {
            $this->queue->resolveIfTimedOut($lobby);
        }

        $this->info("Revisadas {$expired->count()} mesa(s) de Blackjack por tiempo.");

        return self::SUCCESS;
    }
}
