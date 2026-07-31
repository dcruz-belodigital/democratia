<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Achievements\EvaluateUserAchievements;
use App\Events\PollVotingClosed;
use App\Models\Poll;
use App\Models\User;

/**
 * Re-checks achievements for everybody a closed poll could have moved.
 *
 * Closing a poll is the single richest moment in the domain: it is when ballots become
 * complete, when the owner's poll counts as finished, and when the early-participation
 * bonus lands. So it touches the voting, poll-creation and community paths — but not
 * the daily-reward ones, which nothing here can affect.
 *
 * Runs after the points listeners have credited the poll, because several achievement
 * counts are read from those very transactions. Laravel dispatches listeners in
 * discovery order, and this depends on it — hence the explicit re-evaluation on
 * results publication too, which catches anything that arrived late.
 *
 * Idempotent: progress is recomputed from counts rather than incremented, so running
 * this twice writes the same numbers.
 */
class EvaluateAchievementsForClosedPoll
{
    public function __construct(private readonly EvaluateUserAchievements $achievements) {}

    public function handle(PollVotingClosed $event): void
    {
        foreach ($this->affected($event->poll) as $user) {
            $this->achievements->handle($user, [
                ...EvaluateUserAchievements::BALLOT_KEYS,
                ...EvaluateUserAchievements::POLL_KEYS,
                ...EvaluateUserAchievements::IDEA_KEYS,
                ...EvaluateUserAchievements::COMMUNITY_KEYS,
            ]);
        }
    }

    /**
     * The owner plus everybody who took part. A closed poll cannot affect anybody else.
     *
     * @return iterable<int, User>
     */
    private function affected(Poll $poll): iterable
    {
        $participants = User::query()
            ->whereIn('id', $poll->participants()->whereNotNull('user_id')->pluck('user_id'))
            ->get();

        return $participants->contains($poll->owner_id)
            ? $participants
            : $participants->push($poll->owner)->filter();
    }
}
