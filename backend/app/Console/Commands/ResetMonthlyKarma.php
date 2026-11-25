<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Models\KarmaHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * On the 1st of each month, archives last month's final karma standings
 * per group (so "¿quién ganó en septiembre?" stays answerable forever via
 * KarmaHistoryController) and then zeroes everyone's balance for a fresh
 * competition. Karma is also live spendable currency for the games, so
 * this must only ever run once a month, right at the boundary — never
 * mid-month.
 */
class ResetMonthlyKarma extends Command
{
    protected $signature = 'karma:reset-monthly';

    protected $description = "Archives last month's karma ranking per group, then resets everyone's karma to 0";

    public function handle(): int
    {
        $period = now()->subMonth()->format('Y-m');
        $groupsDone = 0;

        foreach (Group::all() as $group) {
            try {
                // Each group's archive-then-reset is one atomic unit — a crash partway through
                // (e.g. the process gets killed) must not leave a group with some history rows
                // written but its balances not yet zeroed, or vice versa. The outer try/catch
                // still isolates one group's total failure from the rest of the batch.
                DB::transaction(function () use ($group, $period) {
                    $memberships = $group->memberships()->orderByDesc('karma_points')->get();
                    $ranked = $memberships->filter(fn ($m) => $m->karma_points > 0)->values();

                    foreach ($ranked as $index => $membership) {
                        KarmaHistory::create([
                            'group_id' => $group->id,
                            'user_id' => $membership->user_id,
                            'period' => $period,
                            'karma_points' => $membership->karma_points,
                            'rank' => $index + 1,
                        ]);
                    }

                    if ($memberships->isNotEmpty()) {
                        $group->memberships()->update(['karma_points' => 0]);
                    }
                });

                $groupsDone++;
            } catch (\Throwable $exception) {
                $this->error("Grupo {$group->id}: fallo archivando karma — {$exception->getMessage()}");
                report($exception);
            }
        }

        $this->info("Karma archivado y reiniciado para {$groupsDone} grupo(s), periodo {$period}.");

        return self::SUCCESS;
    }
}
