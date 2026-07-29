<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Models\Poll;
use Carbon\CarbonImmutable;

/**
 * The lifecycle actions worth offering an owner right now. Offering fewer
 * buttons is a courtesy, not a control: TransitionPoll re-checks every move.
 */
final class PollTransitionOptions
{
    /**
     * @return array<int, PollTransition>
     */
    public function for(Poll $poll): array
    {
        $now = CarbonImmutable::now();

        return match ($poll->status) {
            PollStatus::Draft => [PollTransition::Publish, PollTransition::Cancel],
            PollStatus::CollectingOptions => array_values(array_filter([
                $poll->options_open_at->greaterThan($now) ? PollTransition::StartOptionCollection : null,
                $poll->options_close_at->greaterThan($now) ? PollTransition::CloseOptionCollection : null,
                $poll->hasEnoughOptionsToVote() ? PollTransition::StartVoting : null,
                PollTransition::Cancel,
            ])),
            PollStatus::Voting => [PollTransition::CloseVoting, PollTransition::Cancel],
            PollStatus::Closed => [PollTransition::PublishResults, PollTransition::Cancel],
            PollStatus::ResultsPublished => [PollTransition::UnpublishResults],
            PollStatus::Cancelled => [],
        };
    }
}
