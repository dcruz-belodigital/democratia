<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Achievements\EvaluateUserAchievements;
use App\Events\UserProfileUpdated;

/**
 * Catches the accounts that complete their profile the other way round — verified
 * long ago, language chosen only now.
 */
class EvaluateAchievementsForUpdatedProfile
{
    public function __construct(private readonly EvaluateUserAchievements $achievements) {}

    public function handle(UserProfileUpdated $event): void
    {
        $this->achievements->handle($event->user, EvaluateUserAchievements::PROFILE_KEYS);
    }
}
