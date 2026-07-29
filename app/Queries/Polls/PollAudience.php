<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The registered people who should hear about a change to a poll.
 *
 * Public guests are deliberately excluded: they have no account and Democratia
 * holds no contact details for them, only a browser cookie.
 */
final class PollAudience
{
    /**
     * @return Collection<int, User>
     */
    public function for(Poll $poll): Collection
    {
        return $this->query($poll)->get();
    }

    /**
     * The same audience, minus anybody whose ballot is already in.
     *
     * @return Collection<int, User>
     */
    public function withoutBallot(Poll $poll): Collection
    {
        return $this->query($poll)
            ->whereDoesntHave('participants', fn (Builder $query) => $query
                ->where('poll_id', $poll->getKey())
                ->whereHas('ballot'))
            ->get();
    }

    private function query(Poll $poll): Builder
    {
        return User::query()
            ->where(function (Builder $query) use ($poll): void {
                if ($poll->isPrivate()) {
                    $query->invitedToPoll((int) $poll->getKey());

                    return;
                }

                $query->whereHas('participants', fn (Builder $nested) => $nested->where('poll_id', $poll->getKey()));
            })
            ->orderBy('id');
    }
}
