<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Services\DailyChallengeGenerator;
use Illuminate\Console\Command;

class GenerateDailyChallenges extends Command
{
    protected $signature = 'challenges:generate-daily';

    protected $description = 'Posts one random no-AI daily dare to every group that doesn\'t already have one for today';

    public function handle(DailyChallengeGenerator $generator): int
    {
        $total = 0;

        foreach (Group::all() as $group) {
            try {
                if ($generator->generateFor($group)) {
                    $total++;
                }
            } catch (\Throwable $exception) {
                $this->error("Grupo {$group->id}: fallo generando el reto diario — {$exception->getMessage()}");
                report($exception);
            }
        }

        $this->info("Total: {$total} retos diarios creados.");

        return self::SUCCESS;
    }
}
