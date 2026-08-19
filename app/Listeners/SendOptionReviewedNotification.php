<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PollOptionReviewed;
use App\Notifications\OptionReviewedNotification;

/**
 * Tells the person who suggested an option what the owner decided.
 *
 * Only them, and only when there is an account to tell. Options contributed before
 * participation required an account have nobody to notify, and an owner reviewing
 * their own suggestion is reviewing their own decision.
 */
class SendOptionReviewedNotification
{
    public function handle(PollOptionReviewed $event): void
    {
        $submitter = $event->option->submittedByUser;

        if ($submitter === null || $submitter->is($event->actor)) {
            return;
        }

        $submitter->notify(new OptionReviewedNotification($event->option));
    }
}
