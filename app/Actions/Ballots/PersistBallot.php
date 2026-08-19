<?php

declare(strict_types=1);

namespace App\Actions\Ballots;

use App\Actions\Polls\LogPollActivity;
use App\Enums\PollActivityEvent;
use App\Exceptions\BallotEditsNotAllowed;
use App\Exceptions\PollNotAcceptingBallots;
use App\Models\Ballot;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Shared persistence for both voting methods.
 *
 * Concurrency and replay safety come from three things working together:
 *  - a unique index on (poll_id, participant_id), which makes a second ballot
 *    impossible no matter how many requests arrive at once;
 *  - a single transaction per submission, so a ballot is never left with a
 *    half-written set of preferences or selections;
 *  - catching the unique violation a genuine race produces and completing the
 *    submission as an edit instead, which makes a double click idempotent.
 */
abstract class PersistBallot
{
    public function __construct(protected readonly LogPollActivity $log) {}

    /**
     * @param  Closure(Ballot, Poll): void  $writeDetails
     *
     * @throws PollNotAcceptingBallots|BallotEditsNotAllowed
     */
    protected function persist(
        Poll $poll,
        Participant $participant,
        ?User $actor,
        Closure $writeDetails,
    ): Ballot {
        if (! $poll->acceptsVotesAt()) {
            throw new PollNotAcceptingBallots;
        }

        try {
            return $this->write($poll, $participant, $actor, $writeDetails);
        } catch (UniqueConstraintViolationException) {
            // Another request created the ballot between our check and insert.
            return $this->write($poll, $participant, $actor, $writeDetails);
        }
    }

    /**
     * @param  Closure(Ballot, Poll): void  $writeDetails
     */
    private function write(Poll $poll, Participant $participant, ?User $actor, Closure $writeDetails): Ballot
    {
        return DB::transaction(function () use ($poll, $participant, $actor, $writeDetails): Ballot {
            $existing = Ballot::query()
                ->where('poll_id', $poll->getKey())
                ->where('participant_id', $participant->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null && ! $poll->allow_ballot_edits) {
                throw new BallotEditsNotAllowed;
            }

            $ballot = $existing ?? new Ballot([
                'poll_id' => $poll->getKey(),
                'participant_id' => $participant->getKey(),
                'submitted_at' => CarbonImmutable::now(),
            ]);

            // `updated_at` records the last change; `submitted_at` keeps the
            // moment the participant first voted.
            $ballot->touch();
            $ballot->save();

            $writeDetails($ballot, $poll);

            $this->log->handle(
                $poll,
                $existing === null ? PollActivityEvent::BallotSubmitted : PollActivityEvent::BallotUpdated,
                $actor,
                $participant,
                ['ballot_id' => (int) $ballot->getKey()],
            );

            return $ballot;
        });
    }

    /**
     * The options a ballot for this poll may refer to.
     *
     * Approved ones only. An option still waiting for the owner to look at it, or
     * one they turned down, is on the poll's record but is not on its ballot.
     *
     * @return array<int, int>
     */
    protected function eligibleOptionIds(Poll $poll): array
    {
        return array_map('intval', $poll->approvedOptions()->pluck('id')->all());
    }
}
