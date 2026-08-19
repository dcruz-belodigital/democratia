<?php

declare(strict_types=1);

namespace App\Support;

use App\Data\PollSchedule;
use App\Enums\PollStatus;
use Carbon\CarbonImmutable;

/**
 * Derives the status a poll should be in from its stored status and schedule.
 *
 * This is the single source of truth for time-driven phase changes. It is pure:
 * both the scheduled command and the request-time reconciliation call it, so a
 * late scheduler can never leave the interface in a phase the rules disallow.
 */
final class PollPhaseResolver
{
    public function resolve(
        PollStatus $current,
        PollSchedule $schedule,
        bool $hasEnoughOptions,
        bool $publishResultsAutomatically,
        CarbonImmutable $at,
    ): PollStatus {
        // Drafts wait for an explicit publication; cancelled and already
        // published polls never advance again on their own.
        if (in_array($current, [PollStatus::Draft, PollStatus::Cancelled, PollStatus::ResultsPublished], true)) {
            return $current;
        }

        if ($current === PollStatus::Closed) {
            return $publishResultsAutomatically
                ? PollStatus::ResultsPublished
                : PollStatus::Closed;
        }

        if ($at->greaterThanOrEqualTo($schedule->votingCloseAt)) {
            return $publishResultsAutomatically
                ? PollStatus::ResultsPublished
                : PollStatus::Closed;
        }

        if ($current === PollStatus::Voting) {
            return PollStatus::Voting;
        }

        // A poll may only start voting once it has enough options to vote on.
        // Otherwise it keeps collecting until its voting window elapses.
        if ($at->greaterThanOrEqualTo($schedule->votingOpenAt) && $hasEnoughOptions) {
            return PollStatus::Voting;
        }

        return PollStatus::CollectingOptions;
    }

    /**
     * The phase a schedule describes, read from the clock alone.
     *
     * `resolve()` above answers "has this poll fallen behind its schedule?" and is
     * deliberately forward-only: time passing can advance a poll and must never take
     * one back. This answers a different question — "which phase does *this*
     * schedule put the poll in right now?" — and is the one to ask when an owner has
     * just rewritten the schedule, because moving a deadline into the future is
     * exactly a request to return to an earlier phase.
     *
     * Two states are still immovable, for reasons that are not about the clock:
     * a draft is unpublished and waits for its owner whatever its dates say, and a
     * cancelled poll has stopped for good.
     *
     * A poll whose results are already out stays published when the new schedule
     * still puts voting behind it, even if the owner has since turned automatic
     * publication off. Withdrawing a published result is a deliberate act with its
     * own transition; it is not something a settings save should do as a side
     * effect.
     */
    public function resolveForSchedule(
        PollStatus $current,
        PollSchedule $schedule,
        bool $hasEnoughOptions,
        bool $publishResultsAutomatically,
        CarbonImmutable $at,
    ): PollStatus {
        if (in_array($current, [PollStatus::Draft, PollStatus::Cancelled], true)) {
            return $current;
        }

        if ($at->greaterThanOrEqualTo($schedule->votingCloseAt)) {
            return match (true) {
                $current === PollStatus::ResultsPublished => PollStatus::ResultsPublished,
                $publishResultsAutomatically => PollStatus::ResultsPublished,
                default => PollStatus::Closed,
            };
        }

        if ($at->greaterThanOrEqualTo($schedule->votingOpenAt) && $hasEnoughOptions) {
            return PollStatus::Voting;
        }

        return PollStatus::CollectingOptions;
    }

    /**
     * The moment the poll next changes phase, used for deadline labels and
     * countdowns. Null when nothing is scheduled to happen.
     */
    public function nextDeadline(
        PollStatus $status,
        PollSchedule $schedule,
        CarbonImmutable $at,
    ): ?CarbonImmutable {
        return match ($status) {
            PollStatus::CollectingOptions => $at->lessThan($schedule->optionsCloseAt)
                ? $schedule->optionsCloseAt
                : $schedule->votingOpenAt,
            PollStatus::Voting => $schedule->votingCloseAt,
            default => null,
        };
    }
}
