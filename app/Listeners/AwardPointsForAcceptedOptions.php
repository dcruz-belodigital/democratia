<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardOptionAcceptedPoints;
use App\Events\PollVotingOpened;

/**
 * Credits contributed options once voting opens, which is the moment they can be
 * said to have been accepted: they survived collection and are now on a ballot.
 *
 * Nothing is credited when an option is submitted, so an option withdrawn, removed
 * or edited into a duplicate before voting was never paid for and needs no
 * reversal.
 */
class AwardPointsForAcceptedOptions
{
    public function __construct(private readonly AwardOptionAcceptedPoints $award) {}

    public function handle(PollVotingOpened $event): void
    {
        $this->award->handleForPoll($event->poll);
    }
}
