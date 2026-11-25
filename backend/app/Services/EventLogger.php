<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Group;
use App\Models\User;

class EventLogger
{
    public function __construct(private NotificationDispatcher $notifications) {}

    public function log(string $type, ?User $actor, ?Group $group, array $payload = []): Event
    {
        $event = Event::create([
            'type' => $type,
            'actor_id' => $actor?->id,
            'group_id' => $group?->id,
            'payload' => $payload,
        ]);

        $this->notifications->handle($event);

        return $event;
    }
}
