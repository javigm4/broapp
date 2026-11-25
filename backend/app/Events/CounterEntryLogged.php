<?php

namespace App\Events;

use App\Models\Counter;
use App\Models\CounterEntry;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CounterEntryLogged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Counter $counter, public CounterEntry $entry) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->counter->group_id)];
    }

    public function broadcastAs(): string
    {
        return 'counter.entry_logged';
    }

    public function broadcastWith(): array
    {
        return [
            'counter_id' => $this->counter->id,
            'total' => $this->counter->total(),
            'streak' => $this->counter->currentStreak(),
            'entry' => [
                'id' => $this->entry->id,
                'user_id' => $this->entry->user_id,
                'amount' => $this->entry->amount,
                'created_at' => $this->entry->created_at,
            ],
        ];
    }
}
