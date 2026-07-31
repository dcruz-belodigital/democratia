<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Enums\PollStatus;
use App\Models\PointTransaction;
use App\Models\Poll;

/**
 * Five points to an owner for putting a real poll in front of people.
 *
 * The conditions are what keep this from being a five-points-per-click button.
 * A draft earns nothing, because a draft asks nothing of anybody. A cancelled poll
 * earns nothing. And the poll must be able to reach a vote: either it already has
 * enough options, or it is collecting them, which is a poll whose options are
 * genuinely still being gathered rather than one published empty and abandoned.
 *
 * Publishing is worth less than completing (5 against 10) on purpose. The scarce,
 * valuable thing is a poll that people actually took part in, and an owner who
 * publishes ten polls nobody answers should out-earn nobody.
 */
class AwardPollPublishedPoints
{
    public function __construct(private readonly AwardPoints $award) {}

    public function handle(Poll $poll): ?PointTransaction
    {
        if (! $this->qualifies($poll)) {
            return null;
        }

        return $this->award->handle($poll->owner, PointRule::PollPublished, $poll, [
            'poll_id' => (int) $poll->getKey(),
        ]);
    }

    private function qualifies(Poll $poll): bool
    {
        if ($poll->status === PollStatus::Draft || $poll->status === PollStatus::Cancelled) {
            return false;
        }

        if ($poll->published_at === null) {
            return false;
        }

        return $poll->hasEnoughOptionsToVote() || $poll->status === PollStatus::CollectingOptions;
    }
}
