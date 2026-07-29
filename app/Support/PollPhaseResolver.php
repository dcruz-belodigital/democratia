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
