<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UsersInvitedToPoll;
use App\Models\User;
use App\Notifications\PollInvitationNotification;
use Illuminate\Support\Facades\Notification;

class SendPollInvitationNotifications
{
    /**
     * Only the ids the invite action actually granted are notified, so re-saving
     * a poll with the same invitee list never sends a second invitation.
     */
    public function handle(UsersInvitedToPoll $event): void
    {
        $recipients = User::whereKey($event->userIds)->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new PollInvitationNotification($event->poll, $event->poll->owner),
        );
    }
}
