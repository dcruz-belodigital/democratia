<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PollUpdated;
use App\Models\User;
use App\Notifications\PollUpdatedNotification;
use App\Queries\Polls\PollAudience;
use Illuminate\Support\Facades\Notification;

/**
 * Tells everyone taking part that the poll changed.
 *
 * The person who made the change is left out. They have just been shown exactly
 * what would happen and confirmed it; telling them again is noise, and noise is
 * what makes people stop reading the notifications that matter.
 */
class SendPollUpdatedNotifications
{
    public function __construct(private readonly PollAudience $audience) {}

    public function handle(PollUpdated $event): void
    {
        $recipients = $this->audience->for($event->poll)
            ->reject(fn (User $user): bool => $event->actor !== null && $user->is($event->actor));

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new PollUpdatedNotification($event->poll, $event->notice));
    }
}
