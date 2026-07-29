<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Promotes or demotes an account.
 *
 * The role is written with forceFill deliberately: it is not mass assignable, so
 * this action is the only path to it and the only place the change is recorded.
 */
class ChangeUserRole
{
    public function handle(User $target, UserRole $role, User $actor): User
    {
        if ($target->role() === $role) {
            return $target;
        }

        $previous = $target->role();

        DB::transaction(function () use ($target, $role): void {
            $target->forceFill(['role' => $role])->save();
        });

        // There is no admin audit table; a structured log entry keeps the change
        // attributable without inventing a schema for it.
        Log::info('admin.user.role_changed', [
            'actor_id' => (int) $actor->getKey(),
            'user_id' => (int) $target->getKey(),
            'from' => $previous->value,
            'to' => $role->value,
        ]);

        return $target;
    }
}
