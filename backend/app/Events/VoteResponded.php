<?php

namespace App\Events;

use App\Models\Vote;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Lets an embedded poll (e.g. in the feed) update its tally live as votes come in, without a page reload. */
class VoteResponded implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Vote $vote) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->vote->group_id)];
    }

    public function broadcastAs(): string
    {
        return 'vote.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'vote_id' => $this->vote->id,
            'tally' => $this->vote->tally(),
            'total_responses' => $this->vote->responses()->count(),
        ];
    }
}
