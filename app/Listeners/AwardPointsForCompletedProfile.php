<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardProfileCompletionPoints;
use App\Events\UserProfileUpdated;

/**
 * Catches the accounts that complete their profile the other way round — an
 * address confirmed long ago, and a language chosen only now.
 *
 * Every account that registers today has a language from the moment it is created,
 * so in practice this is the path for accounts that predate that, and for anyone
 * who cleared their name and set it again.
 */
class AwardPointsForCompletedProfile
{
    public function __construct(private readonly AwardProfileCompletionPoints $award) {}

    public function handle(UserProfileUpdated $event): void
    {
        $this->award->handle($event->user);
    }
}
