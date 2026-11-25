<?php

namespace App\Notifications;

use App\Support\PushMessageFormatter;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class GroupActivityPush extends Notification
{
    public function __construct(private string $type, private array $payload) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        return (new WebPushMessage())
            ->title('BroApp')
            ->icon('/assets/icon/favicon.png')
            ->body(PushMessageFormatter::body($this->type, $this->payload))
            ->data(['url' => PushMessageFormatter::url($this->type, $this->payload)]);
    }
}
