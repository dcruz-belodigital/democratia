<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Actions\Points\ReversePollPoints;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use App\Support\PollPhaseResolver;
use Carbon\CarbonImmutable;

/**
 * Puts a poll into the phase its schedule now describes, after an owner has
 * rewritten that schedule.
 *
 * ReconcilePollStatus answers "has the clock moved past this poll?" and only ever
 * walks forward. That is the right rule for time passing and the wrong one here:
 * an owner who moves a deadline into the future is asking for the phase it
 * governs to come back. So this action reads the new schedule from scratch and
 * goes either way.
 *
 * Forward is delegated, not reimplemented — ReconcilePollStatus already walks the
 * intermediate transitions one at a time so each is audited and announced exactly
 * as if the scheduler had run on time.
 *
 * Going back is this action's own work, and it is deliberately not routed through
 * TransitionPoll: that class guarantees a poll never moves backwards and never
 * rewrites a timestamp later than it was, and both guarantees are correct for
 * every caller except this one.
 */
class RealignPollWithSchedule
{
    public function __construct(
        private readonly PollPhaseResolver $resolver,
        private readonly ReconcilePollStatus $reconcile,
        private readonly LogPollActivity $log,
        private readonly ReversePollPoints $points,
    ) {}

    /**
     * Realigns the poll in place and reports how many ballots this destroyed.
     *
     * The poll instance the caller holds carries the new status when this returns,
     * so nothing downstream reads a phase that has just been replaced.
     */
    public function handle(Poll $poll, ?User $actor = null, ?CarbonImmutable $at = null): int
    {
        $at ??= CarbonImmutable::now();

        $poll->ensureApprovedOptionsCount();

        $target = $this->resolver->resolveForSchedule(
            $poll->status,
            $poll->schedule(),
            $poll->hasEnoughOptionsToVote(),
            $poll->publish_results_automatically,
            $at,
        );

        if ($target === $poll->status) {
            return 0;
        }

        if ($target->sequence() > $poll->status->sequence()) {
            $this->reconcile->handle($poll, $at);

            return 0;
        }

        return $this->rewind($poll, $target, $actor);
    }

    /**
     * Takes the poll back to an earlier phase.
     *
     * @return int ballots destroyed on the way
     */
    private function rewind(Poll $poll, PollStatus $target, ?User $actor): int
    {
        $from = $poll->status;

        $discarded = $target === PollStatus::CollectingOptions
            ? $this->discardBallots($poll)
            : 0;

        if ($from === PollStatus::ResultsPublished) {
            $poll->results_published_at = null;
        }

        $this->releaseNotificationClaims($poll, $target);

        $poll->status = $target;
        $poll->save();

        $this->log->handle($poll, PollActivityEvent::PhaseRewound, $actor, metadata: [
            'from' => $from->value,
            'to' => $target->value,
            'discarded_ballots' => $discarded,
        ]);

        return $discarded;
    }

    /**
     * Removes every ballot on the poll, and takes back what they earned.
     *
     * The points go first because the awards are found through the poll they refer
     * to and the ballots they were paid for; reversing them afterwards would leave
     * credit standing for votes that no longer exist. Preferences and selections
     * follow their ballot through the database's cascade.
     */
    private function discardBallots(Poll $poll): int
    {
        $count = $poll->ballots()->count();

        if ($count === 0) {
            return 0;
        }

        $this->points->reverseParticipationAwards($poll, 'poll_rewound');

        $poll->ballots()->delete();

        return $count;
    }

    /**
     * Re-entering a phase makes its announcement due again.
     *
     * Each of these columns is a one-time claim that stops the scheduler
     * announcing the same thing twice. A poll that goes back past the moment one of
     * them describes has not had that announcement made for the run it is about to
     * begin, so the claim is released.
     */
    private function releaseNotificationClaims(Poll $poll, PollStatus $target): void
    {
        if ($target === PollStatus::CollectingOptions) {
            $poll->voting_opened_notified_at = null;
        }

        if ($target->sequence() <= PollStatus::Voting->sequence()) {
            $poll->voting_closing_soon_notified_at = null;
            $poll->results_published_notified_at = null;
        }
    }
}
