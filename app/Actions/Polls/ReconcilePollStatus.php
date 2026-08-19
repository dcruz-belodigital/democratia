<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Models\Poll;
use App\Support\PollPhaseResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Brings a poll's stored status in line with its schedule.
 *
 * Both the scheduled command and the request-time middleware call this, so a
 * paused or delayed scheduler can never leave a participant looking at a phase
 * the clock has already left behind.
 */
class ReconcilePollStatus
{
    public function __construct(
        private readonly PollPhaseResolver $resolver,
        private readonly TransitionPoll $transitions,
    ) {}

    public function handle(Poll $poll, ?CarbonImmutable $at = null): Poll
    {
        $at ??= CarbonImmutable::now();

        // An archived poll's clock has stopped. Without this the dashboard's
        // archived list would reconcile a trashed row, and TransitionPoll's
        // `lockForUpdate()->firstOrFail()` re-read is scoped — so the page that
        // exists to show archived polls would be the one page that cannot.
        if ($poll->trashed()) {
            return $poll;
        }

        if ($poll->status->isTerminal() || $poll->status === PollStatus::Draft) {
            return $poll;
        }

        $poll->ensureApprovedOptionsCount();

        $target = $this->resolver->resolve(
            $poll->status,
            $poll->schedule(),
            $poll->hasEnoughOptionsToVote(),
            $poll->publish_results_automatically,
            $at,
        );

        // Walk one step at a time so every intermediate transition is audited
        // and announced, exactly as if the scheduler had run on time.
        $working = $poll;
        $steps = 0;
        $transitioned = false;

        while ($working->status !== $target && $steps++ < 3) {
            $transition = $this->nextTransition($working->status, $target);

            if ($transition === null) {
                break;
            }

            $working = $this->transitions->handle($working, $transition);
            $transitioned = true;
        }

        // The caller — often a route-bound instance — is refreshed in place so
        // no downstream check runs against the status we just replaced.
        if ($transitioned) {
            $poll->refresh();
        }

        return $poll;
    }

    /**
     * @param  Collection<int, Poll>  $polls
     * @return Collection<int, Poll>
     */
    public function handleMany(Collection $polls, ?CarbonImmutable $at = null): Collection
    {
        return $polls->map(fn (Poll $poll): Poll => $this->handle($poll, $at));
    }

    private function nextTransition(PollStatus $current, PollStatus $target): ?PollTransition
    {
        return match (true) {
            $current === PollStatus::CollectingOptions && $target === PollStatus::Voting => PollTransition::StartVoting,
            $current === PollStatus::CollectingOptions => PollTransition::CloseVoting,
            $current === PollStatus::Voting => PollTransition::CloseVoting,
            $current === PollStatus::Closed && $target === PollStatus::ResultsPublished => PollTransition::PublishResults,
            default => null,
        };
    }
}
