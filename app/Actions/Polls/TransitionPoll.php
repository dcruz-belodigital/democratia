<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Events\PollCancelled;
use App\Events\PollPublished;
use App\Events\PollResultsPublished;
use App\Events\PollVotingClosed;
use App\Events\PollVotingOpened;
use App\Exceptions\InsufficientPollOptions;
use App\Exceptions\InvalidPollTransition;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The single place a poll's status changes.
 *
 * Guarantees:
 *  - the move is checked against PollStatus::allowedTransitions();
 *  - repeating a transition that already happened is a no-op;
 *  - the row is locked for the duration so two concurrent requests cannot both
 *    pass the guard (a no-op on SQLite, which serialises writes anyway);
 *  - schedule timestamps only ever move earlier, never later, so reconciling a
 *    late transition never rewrites history;
 *  - the audit entry and the domain event are written from here, not from the
 *    controllers that trigger them.
 */
class TransitionPoll
{
    public function __construct(private readonly LogPollActivity $log) {}

    public function handle(Poll $poll, PollTransition $transition, ?User $actor = null): Poll
    {
        [$poll, $changed] = DB::transaction(function () use ($poll, $transition, $actor): array {
            /** @var Poll $fresh */
            $fresh = Poll::whereKey($poll->getKey())->lockForUpdate()->firstOrFail();
            $fresh->ensureApprovedOptionsCount();

            if ($this->alreadyApplied($fresh, $transition)) {
                return [$fresh, false];
            }

            $this->guard($fresh, $transition);
            $this->apply($fresh, $transition);
            $fresh->save();

            $this->log->handle($fresh, $transition->activityEvent(), $actor, metadata: [
                'transition' => $transition->value,
                'status' => $fresh->status->value,
            ]);

            return [$fresh, true];
        });

        if ($changed) {
            $this->announce($poll, $transition);
        }

        return $poll;
    }

    /**
     * Idempotency: a status transition whose target is already reached does
     * nothing, and a schedule shortcut whose boundary has passed does nothing.
     */
    private function alreadyApplied(Poll $poll, PollTransition $transition): bool
    {
        $now = CarbonImmutable::now();

        return match ($transition) {
            PollTransition::StartOptionCollection => $poll->options_open_at->lessThanOrEqualTo($now),
            PollTransition::CloseOptionCollection => $poll->options_close_at->lessThanOrEqualTo($now),
            default => $poll->status === $transition->targetStatus(),
        };
    }

    private function guard(Poll $poll, PollTransition $transition): void
    {
        $target = $transition->targetStatus();

        if ($target !== null && ! $poll->status->canTransitionTo($target)) {
            throw InvalidPollTransition::for($transition, $poll->status);
        }

        if ($target === null && $poll->status !== PollStatus::CollectingOptions) {
            throw InvalidPollTransition::for($transition, $poll->status);
        }

        if ($transition === PollTransition::StartVoting && ! $poll->hasEnoughOptionsToVote()) {
            throw new InsufficientPollOptions($poll->minimumOptions(), $poll->pendingOptions()->count());
        }
    }

    private function apply(Poll $poll, PollTransition $transition): void
    {
        $now = CarbonImmutable::now();

        match ($transition) {
            PollTransition::Publish => $this->publish($poll, $now),
            PollTransition::StartOptionCollection => $poll->options_open_at = $now,
            PollTransition::CloseOptionCollection => $this->closeOptionCollection($poll, $now),
            PollTransition::StartVoting => $this->startVoting($poll, $now),
            PollTransition::CloseVoting => $this->closeVoting($poll, $now),
            PollTransition::PublishResults => $this->publishResults($poll, $now),
            PollTransition::UnpublishResults => $this->unpublishResults($poll),
            PollTransition::Cancel => $this->cancel($poll, $now),
        };
    }

    private function publish(Poll $poll, CarbonImmutable $now): void
    {
        $poll->status = PollStatus::CollectingOptions;
        $poll->published_at = $poll->published_at ?? $now;
    }

    private function closeOptionCollection(Poll $poll, CarbonImmutable $now): void
    {
        $poll->options_close_at = $this->earliest($poll->options_close_at, $now);
        $poll->options_open_at = $this->earliest($poll->options_open_at, $poll->options_close_at);
    }

    private function startVoting(Poll $poll, CarbonImmutable $now): void
    {
        $poll->status = PollStatus::Voting;
        $poll->options_close_at = $this->earliest($poll->options_close_at, $now);
        $poll->options_open_at = $this->earliest($poll->options_open_at, $poll->options_close_at);
        $poll->voting_open_at = $this->earliest($poll->voting_open_at, $now);
    }

    private function closeVoting(Poll $poll, CarbonImmutable $now): void
    {
        $poll->status = PollStatus::Closed;
        $poll->voting_close_at = $this->earliest($poll->voting_close_at, $now);
        $poll->voting_open_at = $this->earliest($poll->voting_open_at, $poll->voting_close_at);
        $poll->options_close_at = $this->earliest($poll->options_close_at, $poll->voting_open_at);
        $poll->options_open_at = $this->earliest($poll->options_open_at, $poll->options_close_at);
    }

    private function publishResults(Poll $poll, CarbonImmutable $now): void
    {
        $poll->status = PollStatus::ResultsPublished;
        $poll->results_published_at = $poll->results_published_at ?? $now;
    }

    /**
     * Withdrawing results also turns off automatic publication, otherwise the
     * reconciler would immediately publish them again.
     */
    private function unpublishResults(Poll $poll): void
    {
        $poll->status = PollStatus::Closed;
        $poll->results_published_at = null;
        $poll->publish_results_automatically = false;
    }

    private function cancel(Poll $poll, CarbonImmutable $now): void
    {
        $poll->status = PollStatus::Cancelled;
        $poll->cancelled_at = $now;
    }

    private function earliest(CarbonImmutable $current, CarbonImmutable $candidate): CarbonImmutable
    {
        return $current->lessThanOrEqualTo($candidate) ? $current : $candidate;
    }

    private function announce(Poll $poll, PollTransition $transition): void
    {
        match ($transition) {
            PollTransition::Publish => PollPublished::dispatch($poll),
            PollTransition::StartVoting => PollVotingOpened::dispatch($poll),
            PollTransition::CloseVoting => PollVotingClosed::dispatch($poll),
            PollTransition::PublishResults => PollResultsPublished::dispatch($poll),
            PollTransition::Cancel => PollCancelled::dispatch($poll),
            default => null,
        };
    }
}
