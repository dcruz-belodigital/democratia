<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\User;

/**
 * Ten points, once, for an account that can actually be used.
 *
 * "Complete" is deliberately a low bar, and deliberately not a data-collection
 * exercise: a name, a confirmed address, and a chosen interface language. Nothing
 * here asks for a fact about a person that Democratia does not need in order to
 * run a poll, because points must not become a reason to hand over more than that.
 *
 * The theme preference is not part of the test even though it is a real column.
 * Every account has one from the moment it is created, so requiring it would award
 * the points for nothing and make the rule impossible to explain.
 */
class AwardProfileCompletionPoints
{
    public function __construct(private readonly AwardPoints $award) {}

    public function handle(User $user): ?PointTransaction
    {
        if (! self::qualifies($user)) {
            return null;
        }

        return $this->award->handle($user, PointRule::ProfileCompleted);
    }

    /**
     * Whether this account meets the bar. Static so the help page, the backfill
     * command and the listener all read the same definition.
     */
    public static function qualifies(User $user): bool
    {
        return trim((string) $user->name) !== ''
            && $user->hasVerifiedEmail()
            && $user->locale !== null;
    }
}
