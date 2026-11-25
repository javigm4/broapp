<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Like a real table, everyone's cards are visible to everyone seated — no hidden info to protect here. */
class BlackjackLobbyUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $groupId, public array $lobby) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->groupId)];
    }

    public function broadcastAs(): string
    {
        return 'blackjack.lobby.updated';
    }

    public function broadcastWith(): array
    {
        return ['lobby' => $this->lobby];
    }
}
