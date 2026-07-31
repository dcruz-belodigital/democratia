<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Achievements\EvaluateUserAchievements;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/**
 * The "welcome" achievement, which is the first thing most accounts unlock.
 *
 * Listens to the same event the profile-completion points listen to, because the two
 * share a definition of a complete profile — see AwardProfileCompletionPoints.
 */
class EvaluateAchievementsForVerifiedProfile
{
    public function __construct(private readonly EvaluateUserAchievements $achievements) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->achievements->handle($event->user, EvaluateUserAchievements::PROFILE_KEYS);
        }
    }
}
