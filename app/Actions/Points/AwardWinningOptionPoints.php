<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Models\Poll;
use App\Models\PollOption;
use App\Queries\Polls\PollResultsQuery;

/**
 * Credits the person whose suggestion won.
 *
 * This is the largest single award in the system (5 points), because proposing the
 * option a group actually chose is the most valuable thing a participant can do —
 * and the hardest to fake. It is also the most heavily conditioned:
 *
 *  - the option must have been contributed by a participant, not by the organiser;
 *  - the contributor must not be the poll's owner, so a poll cannot be arranged to
 *    reward its own creator;
 *  - the poll must have drawn at least five valid ballots, so a two-person poll
 *    cannot mint 5 points on demand;
 *  - results must be published, which this action does not merely check but is
 *    structurally unable to bypass — the results query refuses to compute totals
 *    for an unpublished poll at all.
 *
 * A tie pays 3 points to each eligible contributor rather than 5. Sharing first
 * place is a weaker signal than winning outright, and paying the full amount to
 * every one of five tied options would make a deadlocked poll the most lucrative
 * possible outcome.
 */
class AwardWinningOptionPoints
{
    private const MINIMUM_BALLOTS = 5;

    public function __construct(
        private readonly AwardPoints $award,
        private readonly PollResultsQuery $results,
    ) {}

    public function handle(Poll $poll): void
    {
        if (! $poll->hasPublishedResults()) {
            return;
        }

        $results = $this->results->for($poll);

        if ($results->ballotCount() < self::MINIMUM_BALLOTS || ! $results->scoreboard->hasWinner()) {
            return;
        }

        $rule = $results->scoreboard->isTiedAtTheTop()
            ? PointRule::TiedWinningOption
            : PointRule::WinningOption;

        foreach ($results->scoreboard->winnerOptionIds as $optionId) {
            $option = $results->options->get($optionId);

            if (! $option instanceof PollOption || ! $this->isEligible($option, $poll)) {
                continue;
            }

            $this->award->handle($option->submittedByUser, $rule, $option, [
                'poll_id' => (int) $poll->getKey(),
                'ballots' => $results->ballotCount(),
            ]);
        }
    }

    /**
     * A participant-contributed option whose contributor still has an account and
     * is not the poll's owner.
     */
    private function isEligible(PollOption $option, Poll $poll): bool
    {
        return $option->participant_id !== null
            && $option->submitted_by_user_id !== null
            && $option->submitted_by_user_id !== $poll->owner_id
            && $option->submittedByUser !== null;
    }
}
