<?php

namespace App\Console\Commands;

use App\Services\EngagementReminderService;
use Illuminate\Console\Command;

class SendEngagementReminders extends Command
{
    protected $signature = 'engagement:send-reminders';

    protected $description = 'Nudges users whose daily streak is about to break, who have an unclaimed free pack, or who have gone quiet for a couple of days';

    public function handle(EngagementReminderService $reminders): int
    {
        $streaks = $reminders->sendStreakReminders();
        $packs = $reminders->sendFreePackReminders();
        $inactive = $reminders->sendInactivityReminders();

        $this->info("Rachas en riesgo: {$streaks}. Sobres sin reclamar: {$packs}. Recordatorios de inactividad: {$inactive}.");

        return self::SUCCESS;
    }
}
