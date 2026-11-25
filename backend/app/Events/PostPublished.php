<?php

namespace App\Events;

use App\Models\Post;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostPublished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Post $post) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->post->group_id)];
    }

    public function broadcastAs(): string
    {
        return 'post.created';
    }

    public function broadcastWith(): array
    {
        // Anonymity must hold over the socket too - a confession's author is
        // never sent to other members, whether via REST or Reverb.
        $isAnonymous = $this->post->is_anonymous;
        $vote = $this->post->relationLoaded('vote') ? $this->post->vote : null;
        $counter = $this->post->relationLoaded('counter') ? $this->post->counter : null;

        return [
            'post' => [
                'id' => $this->post->id,
                'group_id' => $this->post->group_id,
                'user_id' => $isAnonymous ? null : $this->post->user_id,
                'body' => $this->post->body,
                'is_anonymous' => $isAnonymous,
                'image_path' => $this->post->image_path,
                'created_at' => $this->post->created_at,
                'author' => $isAnonymous ? null : $this->post->author?->only(['id', 'name', 'avatar_url']),
                'likes_count' => 0,
                'liked_by_me' => false,
                'is_mine' => false,
                'comments' => [],
                // Fresh, so nobody has voted/counted yet — no per-viewer state to reconcile.
                'vote' => $vote ? [
                    ...$vote->toArray(),
                    'tally' => $vote->tally(),
                    'total_responses' => 0,
                    'my_response' => null,
                    'is_expired' => false,
                ] : null,
                'counter' => $counter ? [
                    ...$counter->toArray(),
                    'total' => 0,
                    'streak' => 0,
                ] : null,
            ],
        ];
    }
}
