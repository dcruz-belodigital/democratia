<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Exceptions\PollCannotBeArchived;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Puts a finished poll away.
 *
 * Archiving is a soft delete, so this is deliberately *not* a lifecycle
 * transition: the poll's status is untouched, and a poll archived while its
 * results were published still has published results when it comes back. What
 * changes is only whether anybody can reach it. Routing this through
 * TransitionPoll would say something untrue about the poll and would break the
 * rule that a status changes in one place.
 *
 * The status check is repeated here rather than left to the policy, because a
 * request can be replayed against a poll that has moved since the form was drawn.
 */
class ArchivePoll
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * @throws PollCannotBeArchived
     */
    public function handle(Poll $poll, User $actor): Poll
    {
        return DB::transaction(function () use ($poll, $actor): Poll {
            if (! $poll->status->isArchivable()) {
                throw PollCannotBeArchived::whileRunning($poll->status);
            }

            // Written before the delete: afterwards the row is out of scope, and a
            // log entry is easier to trust when it was made while the thing it
            // describes was still ordinary.
            $this->log->handle($poll, PollActivityEvent::PollArchived, $actor, metadata: [
                'status' => $poll->status->value,
            ]);

            $poll->delete();

            return $poll;
        });
    }
}
