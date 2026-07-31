<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\AwardProfileCompletionPoints;
use App\Models\User;
use Illuminate\Auth\Events\Verified;

/**
 * Confirming an address is the last of the three things a complete profile needs
 * for most accounts, so this is where the ten points are usually earned.
 *
 * Listening to Laravel's own `Verified` event covers both routes to a confirmed
 * address: the owner following the emailed link, and an administrator vouching for
 * it on their behalf.
 */
class AwardPointsForVerifiedProfile
{
    public function __construct(private readonly AwardProfileCompletionPoints $award) {}

    public function handle(Verified $event): void
    {
        if ($event->user instanceof User) {
            $this->award->handle($event->user);
        }
    }
}
