<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\PollOption;

/**
 * Two points for an option that made it onto a ballot.
 *
 * Awarded when voting opens, not when the option is submitted. That timing is the
 * whole anti-abuse design: an option withdrawn, removed by the owner or edited into
 * a duplicate before voting was never credited, so there is nothing to take back.
 * "Accepted" means it survived collection and people can now vote on it.
 *
 * Options the owner contributed to their own poll earn nothing. Otherwise the
 * cheapest way to earn points would be to publish a poll, fill it with your own
 * suggestions and never involve another person — which is exactly the activity the
 * points system exists to not reward.
 */
class AwardOptionAcceptedPoints
{
    public function __construct(private readonly AwardPoints $award) {}

    /**
     * @return int how many options were credited
     */
    public function handleForPoll(Poll $poll): int
    {
        if ($poll->status === PollStatus::Cancelled) {
            return 0;
        }

        $credited = 0;

        $poll->approvedOptions()
            ->whereNotNull('submitted_by_user_id')
            ->whereNot('submitted_by_user_id', $poll->owner_id)
            ->with('submittedByUser')
            ->each(function (PollOption $option) use ($poll, &$credited): void {
                if ($option->submittedByUser === null) {
                    return;
                }

                $transaction = $this->award->handle(
                    $option->submittedByUser,
                    PointRule::PollOptionAccepted,
                    $option,
                    ['poll_id' => (int) $poll->getKey()],
                );

                if ($transaction !== null) {
                    $credited++;
                }
            });

        return $credited;
    }
}
