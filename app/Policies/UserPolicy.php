<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Account administration. Every ability is admin-only, and the two destructive
 * ones additionally refuse to act on the acting administrator: an admin who could
 * demote or delete themselves could lock the platform out of its own management.
 */
class UserPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->requireAdmin($user);
    }

    public function view(User $user, User $target): Response
    {
        return $this->requireAdmin($user);
    }

    public function updateRole(User $user, User $target): Response
    {
        if (($denial = $this->requireAdmin($user))->denied()) {
            return $denial;
        }

        return $user->is($target)
            ? Response::deny(__('admin.errors.cannot_change_own_role'))
            : Response::allow();
    }

    public function verifyEmail(User $user, User $target): Response
    {
        if (($denial = $this->requireAdmin($user))->denied()) {
            return $denial;
        }

        return $target->hasVerifiedEmail()
            ? Response::deny(__('admin.errors.already_verified'))
            : Response::allow();
    }

    /**
     * An account that owns a poll or has taken part in one is never deletable: the
     * database refuses it, because it would orphan a poll or destroy a ballot.
     */
    public function delete(User $user, User $target): Response
    {
        if (($denial = $this->requireAdmin($user))->denied()) {
            return $denial;
        }

        if ($user->is($target)) {
            return Response::deny(__('admin.errors.cannot_delete_self'));
        }

        return $target->isDeletable()
            ? Response::allow()
            : Response::deny(__('admin.errors.user_has_records'));
    }

    private function requireAdmin(User $user): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny(__('admin.errors.admin_only'), 403);
    }
}
