<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcasts only PUBLIC state (never a role or a vote-in-progress) — same
 * privacy rule as the anonymous-post fix: private info only ever reaches a
 * player via their own authenticated GET, never over the shared channel.
 */
class SocialGameUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $groupId, public array $publicState) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->groupId)];
    }

    public function broadcastAs(): string
    {
        return 'social_game.updated';
    }

    public function broadcastWith(): array
    {
        return ['game' => $this->publicState];
    }
}
