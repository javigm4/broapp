<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Jobs\FlushCounterNotification;
use App\Models\Event;
use App\Models\Group;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\Post;
use App\Models\User;
use App\Support\GroupNicknames;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Turns a logged Event into per-recipient Notification rows, respecting
 * each recipient's notification_preferences. Fan-out rules (who gets
 * notified for which event type) aren't specified in the product brief,
 * so this is a reasonable default rather than a confirmed business rule.
 */
class NotificationDispatcher
{
    public function __construct(private PushNotifier $push) {}

    public function handle(Event $event): void
    {
        if ($event->type === 'counter.entry_logged') {
            $this->debounceCounterNotification($event);

            return;
        }

        $this->notifyMany($event->type, $this->recipientsFor($event), $this->withActor($event));
    }

    /**
     * Most event payloads only ever carried what each controller happened to
     * pass in (a title, an id, ...) — never who actually did it, so most
     * notifications read as generic ("Nuevo post en el grupo") with no way
     * to tell which member triggered them. Every notification needs to say
     * who, so this stamps the actor's name (and their nickname in this
     * group, if they have one) onto every payload centrally rather than
     * requiring each call site to remember to add it.
     *
     * It also stamps group_id the same way — most controllers never
     * duplicated it into the payload (it's already its own column on
     * Event), but the frontend notification list needs it in the payload
     * to route a tap to where the thing actually happened.
     */
    private function withActor(Event $event): array
    {
        $payload = $event->payload ?? [];

        if ($event->group_id && ! isset($payload['group_id'])) {
            $payload['group_id'] = $event->group_id;
        }

        // An anonymous confession's actor_id is kept on the Event itself (so the
        // author is still excluded from getting notified about their own post),
        // but it must never leak into the payload a recipient can actually read.
        if ($payload['is_anonymous'] ?? false) {
            return $payload;
        }

        if (! $event->actor_id || isset($payload['actor_name'])) {
            return $payload;
        }

        $actor = $event->actor ?? User::find($event->actor_id);

        if (! $actor) {
            return $payload;
        }

        $nickname = $event->group_id
            ? (GroupNicknames::map($event->group ?? Group::find($event->group_id)))[$actor->id] ?? null
            : null;

        return [
            ...$payload,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_nickname' => $nickname,
        ];
    }

    /**
     * Sends one Notification per recipient, respecting preferences. Public
     * so the delayed counter-flush job can reuse it for its own payload.
     */
    public function notifyMany(string $type, iterable $recipients, array $payload): void
    {
        foreach ($recipients as $recipient) {
            $this->notifyOne($recipient, $type, $payload);
        }
    }

    /**
     * Same pipeline as notifyMany() for a single recipient, but lets the
     * caller give each recipient a different payload — needed for pairwise
     * events like a proximity alert, where "who's near me" differs per side.
     */
    public function notifyOne(User $recipient, string $type, array $payload): void
    {
        if (! $this->isEnabled($recipient->id, $type)) {
            return;
        }

        $notification = Notification::create([
            'user_id' => $recipient->id,
            'type' => $type,
            'payload' => $payload,
        ]);

        try {
            broadcast(new NotificationCreated($notification));
        } catch (\Throwable $exception) {
            report($exception);
        }
        $this->push->notifyUser($recipient, $type, $payload);
    }

    /**
     * Coalesces rapid-fire changes to the same counter by the same person
     * into a single notification. Each entry bumps a cached running total
     * and schedules a flush 2s out; only the job carrying the latest
     * version number actually sends anything, so a burst of clicks (e.g.
     * "sumar" x5 in three seconds) produces one "+5" notice, not five.
     */
    private function debounceCounterNotification(Event $event): void
    {
        $counterId = $event->payload['counter_id'] ?? null;
        $amount = $event->payload['amount'] ?? 0;

        if (! $counterId || ! $event->actor_id) {
            return;
        }

        $key = self::debounceKey($counterId, $event->actor_id);
        $state = Cache::get($key, ['amount' => 0, 'version' => 0]);
        $state['amount'] += $amount;
        $state['version']++;
        $state['counter_name'] = $event->payload['counter_name'] ?? ($state['counter_name'] ?? '');
        $state['group_id'] = $event->group_id;

        Cache::put($key, $state, now()->addSeconds(30));

        FlushCounterNotification::dispatch($counterId, $event->actor_id, $state['version'])
            ->delay(now()->addSeconds(2));
    }

    public static function debounceKey(int $counterId, int $actorId): string
    {
        return "counter_debounce:{$counterId}:{$actorId}";
    }

    private function recipientsFor(Event $event): Collection
    {
        return match ($event->type) {
            'post.created', 'group.member_joined', 'vote.created', 'group.contract_updated',
            'challenge.created', 'challenge.completed',
            'lost_item.reported', 'album.pack_opened', 'album.completed', 'album.photo_added',
            'sos.triggered', 'checkers.searching' => $this->otherGroupMembers($event),
            'post.commented' => $this->postThreadParticipants($event),
            'post.liked' => $this->postAuthorOnly($event),
            'counter.countdown_finished' => $this->allGroupMembers($event),
            'album.trade_proposed', 'album.trade_accepted', 'album.trade_declined', 'album.trade_cancelled' => $this->tradeOtherPartyOnly($event),
            default => collect(),
        };
    }

    /** The other side of a trade — payload always carries their id explicitly rather than needing a lookup, since each trade event already knows exactly who that is. */
    private function tradeOtherPartyOnly(Event $event): Collection
    {
        $otherUserId = $event->payload['other_user_id'] ?? null;

        return $otherUserId ? User::where('id', $otherUserId)->get() : collect();
    }

    private function otherGroupMembers(Event $event): Collection
    {
        if (! $event->group_id) {
            return collect();
        }

        return Group::find($event->group_id)?->members()
                ->where('users.id', '!=', $event->actor_id)
                ->get() ?? collect();
    }

    /** Like otherGroupMembers(), but for system-triggered events with no actor to exclude. */
    private function allGroupMembers(Event $event): Collection
    {
        if (! $event->group_id) {
            return collect();
        }

        return Group::find($event->group_id)?->members()->get() ?? collect();
    }

    private function postThreadParticipants(Event $event): Collection
    {
        $postId = $event->payload['post_id'] ?? null;
        $post = $postId ? Post::with('comments')->find($postId) : null;

        if (! $post) {
            return collect();
        }

        $ids = $post->comments->pluck('user_id')
            ->push($post->user_id)
            ->unique()
            ->reject(fn ($id) => $id === $event->actor_id);

        return User::whereIn('id', $ids)->get();
    }

    private function postAuthorOnly(Event $event): Collection
    {
        $postId = $event->payload['post_id'] ?? null;
        $post = $postId ? Post::find($postId) : null;

        if (! $post || $post->user_id === $event->actor_id) {
            return collect();
        }

        return User::where('id', $post->user_id)->get();
    }

    private function isEnabled(int $userId, string $eventType): bool
    {
        $pref = NotificationPreference::where('user_id', $userId)->where('event_type', $eventType)->first();

        return $pref?->enabled ?? true;
    }
}
