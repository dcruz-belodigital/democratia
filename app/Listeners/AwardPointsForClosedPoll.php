<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardPollCompletionPoints;
use App\Events\PollVotingClosed;

/**
 * Credits the owner's completion bonus, every valid ballot, and the early
 * participation top-up, once voting has closed and the ballots are final.
 *
 * Paying at close rather than at submission is what makes ballot points
 * unfarmable: a vote is only worth something once the poll it belongs to finished
 * normally with real turnout, so there is never a window where points exist for a
 * ballot that is later withdrawn or a poll that is later cancelled.
 */
class AwardPointsForClosedPoll
{
    public function __construct(private readonly AwardPollCompletionPoints $award) {}

    public function handle(PollVotingClosed $event): void
    {
        $this->award->handle($event->poll);
    }
}
