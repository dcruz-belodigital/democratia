<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Enums\PollStatus;
use App\Models\Ballot;
use App\Models\Poll;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Everything credited when a poll finishes properly: the owner's completion
 * bonus, one award per valid ballot, and the early-participation top-up.
 *
 * Awarding at close rather than at submission is the simpler robust choice, and it
 * is what makes ballot points impossible to farm. A ballot only becomes worth
 * anything once the poll it belongs to closed normally with real turnout, so there
 * is no window in which points exist for a vote that is later withdrawn, and no
 * reversal to write when a poll is cancelled — it simply never qualified.
 *
 * "Real turnout" is defined once, in `hasGenuineTurnout()`: at least two ballots
 * from people other than the owner, or three valid ballots in total. Either way an
 * owner voting alone in their own poll qualifies for nothing.
 */
class AwardPollCompletionPoints
{
    /**
     * How many of the first non-owner voters receive the early bonus, and the
     * turnout a poll must reach before that bonus means anything.
     */
    private const EARLY_VOTERS = 5;

    private const EARLY_BONUS_MINIMUM_BALLOTS = 5;

    public function __construct(private readonly AwardPoints $award) {}

    public function handle(Poll $poll): void
    {
        if (! $this->qualifies($poll)) {
            return;
        }

        $ballots = $this->validBallots($poll);

        $this->awardOwner($poll);
        $this->awardVoters($poll, $ballots);
        $this->awardEarlyParticipation($poll, $ballots);
    }

    /**
     * A poll that closed normally and drew real participation. Cancelled polls and
     * polls whose only voter was their own owner are excluded.
     */
    public function qualifies(Poll $poll): bool
    {
        if ($poll->status === PollStatus::Cancelled) {
            return false;
        }

        if (! in_array($poll->status, [PollStatus::Closed, PollStatus::ResultsPublished], true)) {
            return false;
        }

        return $this->hasGenuineTurnout($poll);
    }

    /**
     * Two ballots from people other than the owner, or three in total.
     *
     * Both thresholds exist because either alone has a hole: counting only
     * non-owner ballots would refuse a genuine three-person poll the owner also
     * voted in, and counting only the total would accept a poll where the owner is
     * the sole participant of a very small group.
     */
    private function hasGenuineTurnout(Poll $poll): bool
    {
        $total = $poll->ballots()->count();
        $fromOthers = $poll->ballots()
            ->whereHas('participant', fn (Builder $query) => $query->whereNot('user_id', $poll->owner_id))
            ->count();

        return $fromOthers >= 2 || ($total >= 3 && $fromOthers >= 1);
    }

    private function awardOwner(Poll $poll): void
    {
        $this->award->handle($poll->owner, PointRule::PollCompleted, $poll, [
            'poll_id' => (int) $poll->getKey(),
            'ballots' => $poll->ballots()->count(),
        ]);
    }

    /**
     * Three points per ballot, to the account that cast it.
     *
     * Ballots from participants that predate the account requirement are skipped:
     * there is no account to credit. Their votes still count towards the poll's
     * result and towards its turnout — they simply earn nobody points.
     *
     * @param  Collection<int, Ballot>  $ballots
     */
    private function awardVoters(Poll $poll, Collection $ballots): void
    {
        foreach ($ballots as $ballot) {
            $voter = $ballot->participant?->user;

            if ($voter === null) {
                continue;
            }

            $this->award->handle($voter, PointRule::BallotCompleted, $ballot, [
                'poll_id' => (int) $poll->getKey(),
            ]);
        }
    }

    /**
     * One extra point for being among the first five non-owner voters, and only in
     * a poll that eventually drew five valid ballots.
     *
     * The turnout condition is what stops this being a race worth gaming: you
     * cannot know at voting time whether the poll will reach five ballots, so the
     * only way to earn it is to take part early in something that turned out to
     * matter. One point is small on purpose — enough to nudge, not enough to make
     * voting late feel pointless.
     *
     * @param  Collection<int, Ballot>  $ballots
     */
    private function awardEarlyParticipation(Poll $poll, Collection $ballots): void
    {
        if ($ballots->count() < self::EARLY_BONUS_MINIMUM_BALLOTS) {
            return;
        }

        $ballots
            ->filter(fn (Ballot $ballot): bool => $ballot->participant?->user_id !== null
                && $ballot->participant->user_id !== $poll->owner_id)
            ->take(self::EARLY_VOTERS)
            ->each(function (Ballot $ballot) use ($poll): void {
                $this->award->handle($ballot->participant->user, PointRule::EarlyParticipationBonus, $ballot, [
                    'poll_id' => (int) $poll->getKey(),
                ]);
            });
    }

    /**
     * The poll's ballots in the order they were cast, which is what "first five"
     * has to mean. The id is the tiebreak so two ballots recorded in the same
     * second are ordered the same way on every run.
     *
     * @return Collection<int, Ballot>
     */
    private function validBallots(Poll $poll): Collection
    {
        return $poll->ballots()
            ->with('participant.user')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();
    }
}
