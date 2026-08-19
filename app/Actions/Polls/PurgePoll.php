<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Actions\Points\ReversePollPoints;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Destroys an archived poll and everything that belonged to it.
 *
 * The only place in the application a poll row is ever really removed, and the
 * only one that may call `forceDelete` — see the architecture test that holds
 * that line. Everything else that looks like deleting a poll is archiving.
 *
 * **The order below is not a preference.** Every foreign key into `polls`
 * cascades, so `DELETE FROM polls` looks like it should be enough — but
 * `ballot_preferences.poll_option_id` and `ballot_selections.poll_option_id` are
 * RESTRICT. Cascade order across sibling child tables is unspecified, so a bare
 * delete is a coin flip: reach `poll_options` while a ballot still references one
 * and the constraint fires and the statement aborts. Ballots first, and their
 * preferences and selections follow them down their own cascade.
 *
 * Points are reversed before anything is removed. The ledger is append-only and
 * survives the poll — a balance that drops has to stay explainable — and the
 * reversal is found through `subject_id` and `metadata->poll_id`, both of which
 * need only the poll's key. Doing it first keeps the ledger readable in order.
 *
 * The poll's own audit trail dies with it, which is why what happened is written
 * to the application log instead: `poll_activity_logs.poll_id` is NOT NULL and
 * every row in it is meaningless without the poll, so preserving them would mean
 * orphaning a table to record something no one could interpret. Counts, never
 * contents — the same rule the audit trail itself follows.
 */
class PurgePoll
{
    public function __construct(private readonly ReversePollPoints $points) {}

    public function handle(Poll $poll, User $actor): void
    {
        $summary = [
            'actor_id' => (int) $actor->getKey(),
            'poll_id' => (int) $poll->getKey(),
            'owner_id' => (int) $poll->owner_id,
            'title' => $poll->title,
            'status' => $poll->status->value,
            'ballots' => $poll->ballots()->count(),
            'options' => $poll->options()->count(),
            'participants' => $poll->participants()->count(),
        ];

        DB::transaction(function () use ($poll, &$summary): void {
            $summary['points_reversed'] = $this->points->handle($poll, 'poll_purged');

            $poll->ballots()->delete();
            $poll->options()->delete();
            $poll->participants()->delete();
            $poll->invitations()->delete();
            $poll->activityLogs()->delete();
            $poll->pins()->delete();

            // On the builder, not on the model: `$poll->forceDelete()` would issue a
            // bare `DELETE FROM polls` and lean on the cascade order this method
            // exists to avoid depending on.
            Poll::withTrashed()->whereKey($poll->getKey())->forceDelete();
        });

        Log::info('admin.poll.purged', $summary);
    }
}
