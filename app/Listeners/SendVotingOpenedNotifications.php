<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PollVotingOpened;
use App\Notifications\VotingOpenedNotification;
use App\Queries\Polls\PollAudience;
use Illuminate\Support\Facades\Notification;

class SendVotingOpenedNotifications
{
    public function __construct(private readonly PollAudience $audience) {}

    public function handle(PollVotingOpened $event): void
    {
        // The claim is an atomic conditional update, so this fires exactly once
        // whether voting was opened by the owner or by the scheduler.
        if (! $event->poll->claimVotingOpenedNotification()) {
            return;
        }

        $recipients = $this->audience->for($event->poll);

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new VotingOpenedNotification($event->poll));
        }
    }
}
