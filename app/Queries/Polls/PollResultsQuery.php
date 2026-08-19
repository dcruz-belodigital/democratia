<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Data\PollResults;
use App\Data\Scoring\ApprovalBallot;
use App\Data\Scoring\RankedBallot;
use App\Exceptions\PollResultsNotPublished;
use App\Models\Ballot;
use App\Models\BallotPreference;
use App\Models\BallotSelection;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Scoring\ScorerFactory;
use Illuminate\Support\Collection;

/**
 * The only place option totals are ever computed.
 *
 * It refuses to run for a poll whose results are not published, so no accidental
 * call from a controller, view or export can leak a total early. Results are
 * derived from the stored ballots every time, which keeps them reproducible.
 */
final class PollResultsQuery
{
    public function __construct(private readonly ScorerFactory $scorers) {}

    /**
     * @throws PollResultsNotPublished
     */
    public function for(Poll $poll): PollResults
    {
        if (! $poll->hasPublishedResults()) {
            throw new PollResultsNotPublished;
        }

        // The submitter is eager-loaded so the results table can credit each
        // option, and so the winning-option award can read who to credit, without
        // a query per option.
        $options = $poll->approvedOptions()
            ->with('submittedByUser:id,name')
            ->get()
            ->keyBy(fn (PollOption $option): int => (int) $option->getKey());
        $optionIds = $options->keys()->map('intval')->all();

        $scoreboard = $this->scorers
            ->for($poll->voting_method)
            ->score($optionIds, $this->ballots($poll));

        return new PollResults(
            poll: $poll,
            scoreboard: $scoreboard,
            options: $options,
            invitedCount: $poll->isPrivate() ? $poll->invitations()->active()->count() : null,
            participantCount: $poll->participants()->count(),
            participants: $poll->anonymous_results ? collect() : $this->participants($poll),
        );
    }

    /**
     * @return array<int, RankedBallot|ApprovalBallot>
     */
    private function ballots(Poll $poll): array
    {
        $relation = $poll->voting_method->isRanking() ? 'preferences' : 'selections';

        return $poll->ballots()
            ->with($relation)
            ->get()
            ->map(fn (Ballot $ballot) => $poll->voting_method->isRanking()
                ? new RankedBallot(
                    (int) $ballot->getKey(),
                    $ballot->preferences
                        ->mapWithKeys(fn (BallotPreference $preference): array => [
                            (int) $preference->poll_option_id => (int) $preference->rank,
                        ])
                        ->all(),
                )
                : new ApprovalBallot(
                    (int) $ballot->getKey(),
                    $ballot->selections
                        ->map(fn (BallotSelection $selection): int => (int) $selection->poll_option_id)
                        ->all(),
                ))
            ->all();
    }

    /**
     * Who took part, for polls the owner configured as not anonymous.
     *
     * Names come from the linked account so a renamed profile is reflected here,
     * falling back to the stored name for participants that predate the account
     * requirement. The `legacy_guest` flag lets the view label those honestly
     * instead of presenting a historical anonymous browser as a platform member.
     * Guest token hashes are never read.
     *
     * @return Collection<int, array{name: string, voted: bool, legacy_guest: bool}>
     */
    private function participants(Poll $poll): Collection
    {
        return $poll->participants()
            ->with('user:id,name')
            ->withExists('ballot')
            ->orderBy('display_name')
            ->get()
            ->map(fn (Participant $participant): array => [
                'name' => $participant->displayName(),
                'voted' => (bool) $participant->ballot_exists,
                'legacy_guest' => $participant->isLegacyGuest(),
            ]);
    }
}
