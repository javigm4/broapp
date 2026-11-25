<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\GroupActivityPush;

/**
 * Sends a real browser push (Web Push/VAPID) to every device where the user
 * has notifications enabled — no app store, no native build, works from the
 * plain web app. A user with no active subscription just gets skipped.
 */
class PushNotifier
{
    public function notifyUser(User $user, string $type, array $payload): void
    {
        if ($user->pushSubscriptions()->doesntExist()) {
            return;
        }

        $user->notify(new GroupActivityPush($type, $payload));
    }
}
