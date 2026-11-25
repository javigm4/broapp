<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Checkers has no hidden info (both players see the same board), so the whole state is safe to broadcast. */
class CheckersGameUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $groupId, public array $state) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->groupId)];
    }

    public function broadcastAs(): string
    {
        return 'checkers.updated';
    }

    public function broadcastWith(): array
    {
        return ['game' => $this->state];
    }
}
