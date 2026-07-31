<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardPollPublishedPoints;
use App\Events\PollPublished;

/**
 * Credits the owner when a poll leaves draft.
 *
 * Synchronous rather than queued: the owner is looking at the page that renders
 * their balance, and the award is one indexed insert. Safe to run repeatedly —
 * every award is idempotent on its rule and subject — which matters because this
 * event fires both from the owner's own transition and from the scheduler
 * reconciling a poll whose clock has moved on.
 */
class AwardPointsForPublishedPoll
{
    public function __construct(private readonly AwardPollPublishedPoints $award) {}

    public function handle(PollPublished $event): void
    {
        $this->award->handle($event->poll);
    }
}
