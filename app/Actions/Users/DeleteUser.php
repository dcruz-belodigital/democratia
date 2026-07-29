<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Exceptions\UserCannotBeDeleted;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Removes an account that holds no records.
 *
 * An account that owns a poll or has taken part in one is refused here and would
 * be refused by the database anyway: the RESTRICT foreign keys exist so a ballot
 * can never be destroyed as a side effect of deleting a person. Removing such an
 * account needs an anonymisation policy, which this version does not define.
 */
class DeleteUser
{
    /**
     * @throws UserCannotBeDeleted
     */
    public function handle(User $target, User $actor): void
    {
        if ($actor->is($target)) {
            throw UserCannotBeDeleted::isSelf();
        }

        if (! $target->isDeletable()) {
            throw UserCannotBeDeleted::holdsRecords();
        }

        $id = (int) $target->getKey();

        DB::transaction(function () use ($target): void {
            $target->pollInvitations()->delete();
            $target->notifications()->delete();
            $target->delete();
        });

        Log::info('admin.user.deleted', [
            'actor_id' => (int) $actor->getKey(),
            'user_id' => $id,
        ]);
    }
}
