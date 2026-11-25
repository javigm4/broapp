<?php

namespace App\Jobs;

use App\Models\Counter;
use App\Services\NotificationDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Fires 2s after a counter.entry_logged event. If a newer entry arrived in
 * the meantime, the cached "version" will have moved on and this run is a
 * no-op — only the job for the latest entry in a burst actually notifies,
 * carrying the net amount accumulated across the whole burst.
 */
class FlushCounterNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $counterId,
        public int $actorId,
        public int $version
    ) {}

    public function handle(NotificationDispatcher $dispatcher): void
    {
        $key = NotificationDispatcher::debounceKey($this->counterId, $this->actorId);
        $state = Cache::get($key);

        if (! $state || $state['version'] !== $this->version) {
            return;
        }

        Cache::forget($key);

        if ((int) $state['amount'] === 0) {
            return;
        }

        $counter = Counter::find($this->counterId);
        $actor = \App\Models\User::find($this->actorId);

        if (! $counter || ! $actor) {
            return;
        }

        $recipients = $counter->group->members()->where('users.id', '!=', $this->actorId)->get();

        $dispatcher->notifyMany('counter.entry_logged', $recipients, [
            'group_id' => $counter->group_id,
            'counter_id' => $counter->id,
            'counter_name' => $counter->name,
            'amount' => $state['amount'],
            'actor_name' => $actor->name,
        ]);
    }
}
