<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PollResultsPublished;
use App\Notifications\ResultsPublishedNotification;
use App\Queries\Polls\PollAudience;
use Illuminate\Support\Facades\Notification;

class SendResultsPublishedNotifications
{
    public function __construct(private readonly PollAudience $audience) {}

    public function handle(PollResultsPublished $event): void
    {
        if (! $event->poll->claimResultsPublishedNotification()) {
            return;
        }

        $recipients = $this->audience->for($event->poll);

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ResultsPublishedNotification($event->poll));
        }
    }
}
