<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Actions\Polls\ReconcilePollStatus;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The groupings the dashboard is built from. Each group is capped, so the page
 * runs a bounded number of bounded queries.
 */
final class DashboardPollGroups
{
    private const PER_GROUP = 5;

    public function __construct(
        private readonly PollCardQuery $cards,
        private readonly ReconcilePollStatus $reconcile,
    ) {}

    /**
     * @return array<string, Collection<int, Poll>>
     */
    public function for(User $user): array
    {
        $groups = [
            'drafts' => $this->take($this->cards->accessibleTo($user)->withStatus(PollStatus::Draft)),
            'awaiting_options' => $this->take($this->cards->accessibleTo($user)->withStatus(PollStatus::CollectingOptions)),
            'awaiting_vote' => $this->take(
                $this->cards->accessibleTo($user)
                    ->withStatus(PollStatus::Voting)
                    ->whereDoesntHave('participants', fn (Builder $query) => $query->whereBelongsTo($user)->whereHas('ballot'))
            ),
            'active' => $this->take(
                $this->cards->accessibleTo($user)->withStatus(PollStatus::CollectingOptions, PollStatus::Voting)
            ),
            'completed' => $this->take($this->cards->accessibleTo($user)->withStatus(PollStatus::ResultsPublished)),
        ];

        // A dashboard is an access point, so any poll whose clock has moved on
        // is brought up to date before it is rendered.
        foreach ($groups as $key => $polls) {
            $groups[$key] = $this->reconcile->handleMany($polls);
        }

        return $groups;
    }

    /**
     * @return Collection<int, Poll>
     */
    private function take(Builder $query): Collection
    {
        return $query->limit(self::PER_GROUP)->get();
    }
}
