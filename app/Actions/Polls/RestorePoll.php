<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Brings an archived poll back into circulation.
 *
 * The clock kept running while it was away, so a poll restored months later may
 * be overdue for a phase it never reached — a closed poll set to publish its
 * results automatically is the ordinary case. Reconciling here rather than
 * leaving it to the next request means the poll is already correct the first time
 * anybody looks at it, and the transition is audited and announced exactly as it
 * would have been had the poll never been archived.
 *
 * That announcement is deliberate. Participants were told nothing while the poll
 * was away; being told its results are out, late, is better than a result
 * appearing in silence.
 */
class RestorePoll
{
    public function __construct(
        private readonly LogPollActivity $log,
        private readonly ReconcilePollStatus $reconcile,
    ) {}

    public function handle(Poll $poll, User $actor): Poll
    {
        DB::transaction(function () use ($poll, $actor): void {
            $poll->restore();

            $this->log->handle($poll, PollActivityEvent::PollRestored, $actor, metadata: [
                'status' => $poll->status->value,
            ]);
        });

        // Outside the transaction: reconciling may transition the poll, and the
        // notifications that go with a transition are queued after commit anyway.
        return $this->reconcile->handle($poll);
    }
}
