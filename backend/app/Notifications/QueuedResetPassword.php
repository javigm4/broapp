<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * The stock ResetPassword notification sends synchronously — a single
 * outbound SMTP hiccup (the VPS's connection to Gmail is intermittently
 * flaky, not permanently down) fails the whole request with no retry, so
 * "forgot password" quietly doesn't arrive about half the time. Queuing it
 * lets the already-running queue worker retry with backoff instead of
 * gambling on one attempt.
 */
class QueuedResetPassword extends BaseResetPassword implements ShouldQueue
{
    use Queueable;

    public $tries = 5;

    /** @return array<int, int> seconds before each retry — spread over ~35 minutes so a temporary connectivity dip has room to clear. */
    public function backoff(): array
    {
        return [30, 60, 180, 600, 1800];
    }
}
