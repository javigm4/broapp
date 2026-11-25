<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Same reasoning as QueuedResetPassword: the stock notification sends synchronously, so one
 * flaky SMTP connection attempt to Gmail loses the email outright with no retry.
 */
class QueuedVerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;

    public $tries = 5;

    /** @return array<int, int> seconds before each retry — spread over ~35 minutes. */
    public function backoff(): array
    {
        return [30, 60, 180, 600, 1800];
    }
}
