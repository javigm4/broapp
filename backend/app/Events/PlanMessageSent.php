<?php

namespace App\Events;

use App\Models\PlanMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcasts on the group's existing channel (not a new per-plan one) so it
 * reuses the same channel authorization already in place — the frontend
 * just filters by plan_id client-side, the same way it already does for
 * vote.updated inside the feed.
 */
class PlanMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public PlanMessage $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->message->plan->group_id)];
    }

    public function broadcastAs(): string
    {
        return 'plan.message.created';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'plan_id' => $this->message->plan_id,
                'user_id' => $this->message->user_id,
                'body' => $this->message->body,
                'created_at' => $this->message->created_at,
                'author' => $this->message->author?->only(['id', 'name', 'avatar_url']),
            ],
        ];
    }
}
