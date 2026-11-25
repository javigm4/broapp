<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Services\WeeklyChallengeGenerator;
use Illuminate\Console\Command;

class GenerateWeeklyChallenges extends Command
{
    protected $signature = 'challenges:generate-weekly';

    protected $description = 'Asks Gemini for a weekly group challenge + one personal challenge per member, for every group';

    public function handle(WeeklyChallengeGenerator $generator): int
    {
        $total = 0;

        foreach (Group::all() as $group) {
            try {
                $created = $generator->generateFor($group);
                $total += $created;
                $this->info("Grupo {$group->id} ({$group->name}): {$created} retos creados.");
            } catch (\Throwable $exception) {
                $this->error("Grupo {$group->id}: fallo generando retos — {$exception->getMessage()}");
                report($exception);
            }
        }

        $this->info("Total: {$total} retos creados.");

        return self::SUCCESS;
    }
}
