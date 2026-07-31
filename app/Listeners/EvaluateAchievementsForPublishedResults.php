<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Achievements\EvaluateUserAchievements;
use App\Events\PollResultsPublished;
use App\Models\User;

/**
 * Re-checks the idea achievements once a winner is known.
 *
 * Winning-option points are only awarded at publication, so this is the first moment
 * `popular_idea`, `idea_maker` and the hidden achievement can be true. The poll and
 * ballot paths are re-checked as well, because publication can follow a close whose
 * event this application never saw — a poll reconciled by the scheduler after a long
 * outage, for instance.
 */
class EvaluateAchievementsForPublishedResults
{
    public function __construct(private readonly EvaluateUserAchievements $achievements) {}

    public function handle(PollResultsPublished $event): void
    {
        $contributors = User::query()
            ->whereIn('id', $event->poll->options()->whereNotNull('submitted_by_user_id')->pluck('submitted_by_user_id'))
            ->get();

        foreach ($contributors as $user) {
            $this->achievements->handle($user, EvaluateUserAchievements::IDEA_KEYS);
        }

        if ($event->poll->owner !== null) {
            $this->achievements->handle($event->poll->owner, EvaluateUserAchievements::POLL_KEYS);
        }
    }
}
