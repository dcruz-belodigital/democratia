<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone changed something about their own account: their name, or their
 * interface language.
 *
 * It exists so that the rule "a complete profile earns points once" has somewhere
 * to live other than in each of the controllers that can complete one. Confirming
 * an address dispatches Laravel's own `Verified` event and is handled separately.
 */
class UserProfileUpdated
{
    use Dispatchable;

    public function __construct(public readonly User $user) {}
}
