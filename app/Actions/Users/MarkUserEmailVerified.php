<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Log;

/**
 * Confirms an address on someone's behalf, for when a person cannot receive the
 * verification email. It is recorded, because an administrator vouching for an
 * address is a different fact from the owner proving it.
 */
class MarkUserEmailVerified
{
    public function handle(User $target, User $actor): User
    {
        if ($target->hasVerifiedEmail()) {
            return $target;
        }

        $target->markEmailAsVerified();

        event(new Verified($target));

        Log::info('admin.user.email_verified', [
            'actor_id' => (int) $actor->getKey(),
            'user_id' => (int) $target->getKey(),
        ]);

        return $target;
    }
}
