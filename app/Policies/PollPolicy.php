<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Every rule here is evaluated on the server. Blade only ever mirrors these
 * decisions for presentation.
 *
 * The nullability of the first parameter is the access model in miniature.
 * `view` and `viewResults` accept `?User`, because reading a discoverable public
 * poll and its published results needs no account. Everything else takes a plain
 * `User`, so the Gate refuses a visitor without one before the method runs at
 * all: participation requires an identity the platform can hold to account.
 *
 * An admin passes every ownership and invitation check: they see and administer
 * every poll on the platform. Two rules still apply to them, and both are worth
 * stating because they look like exceptions and are not:
 *
 *  - `viewResults` is a *phase* check, not a role check. It already refuses the
 *    poll's own owner before publication, so admitting an admin early would turn
 *    "nobody can see totals before publication" into "nobody except an admin".
 *  - `participate` is an *entitlement* check. An admin manages polls; they do not
 *    acquire the right to add a ballot to a private poll they were not invited to.
 */
class PollPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Access to a poll a person may not see is reported as "not found" so the
     * existence of a private poll is never disclosed.
     */
    public function view(?User $user, Poll $poll): Response
    {
        if ($this->isAdmin($user) || $poll->isOwnedBy($user)) {
            return Response::allow();
        }

        if (! in_array($poll->status->value, PollStatus::participantVisibleValues(), true)) {
            return $this->hidden();
        }

        if ($poll->isPublic()) {
            return Response::allow();
        }

        return $user !== null && $poll->hasActiveInvitationFor($user)
            ? Response::allow()
            : $this->hidden();
    }

    public function create(User $user): Response
    {
        return $this->requireVerifiedEmail($user);
    }

    public function update(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll)
            ?? $this->requireNotCancelled($poll)
            ?? Response::allow();
    }

    /**
     * Only drafts are deletable, for admins as well. A published poll is cancelled
     * instead, which keeps its ballots and its audit trail — and the RESTRICT
     * foreign keys would refuse the delete anyway.
     */
    public function delete(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll)
            ?? ($poll->status === PollStatus::Draft
                ? Response::allow()
                : Response::deny(__('polls.errors.not_deletable')));
    }

    public function manageOptions(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll)
            ?? (in_array($poll->status, [PollStatus::Draft, PollStatus::CollectingOptions], true)
                ? Response::allow()
                : Response::deny(__('options.errors.immutable')));
    }

    public function manageInvitations(User $user, Poll $poll): Response
    {
        if ($denial = $this->requireOwnerOrAdmin($user, $poll)) {
            return $denial;
        }

        if ($poll->isPublic()) {
            return Response::deny(__('polls.invitations.public_notice'));
        }

        return $this->requireNotCancelled($poll) ?? Response::allow();
    }

    public function transition(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll) ?? Response::allow();
    }

    public function regeneratePublicId(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll)
            ?? $this->requireNotCancelled($poll)
            ?? Response::allow();
    }

    /**
     * Reaching a poll's management view, including its participation counts.
     */
    public function viewParticipation(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll) ?? Response::allow();
    }

    /**
     * Whether this person is entitled to take part at all, regardless of phase.
     *
     * The non-nullable `User` is the rule, not an oversight: taking part requires
     * an account, so the Gate refuses a visitor without one before this method is
     * even entered. Reading a poll is a separate question, answered by `view`.
     *
     * Administering a poll is not the same as being entitled to vote in it, so an
     * admin gets no invitation here that they were not given.
     */
    public function participate(User $user, Poll $poll): Response
    {
        $view = $this->view($user, $poll);

        if ($view->denied()) {
            return $view;
        }

        if (! $user->hasVerifiedEmail()) {
            return Response::deny(__('auth.verify_email.required'));
        }

        if ($poll->isPrivate() && ! $poll->isOwnedBy($user) && ! $poll->hasActiveInvitationFor($user)) {
            return $this->hidden();
        }

        return Response::allow();
    }

    public function submitOption(User $user, Poll $poll): Response
    {
        $participation = $this->participate($user, $poll);

        if ($participation->denied()) {
            return $participation;
        }

        if (! $poll->option_mode->isOpenToParticipants() && ! $poll->isOwnedBy($user)) {
            return Response::deny(__('options.errors.not_accepting'));
        }

        return $poll->acceptsOptionsAt()
            ? Response::allow()
            : Response::deny(__('options.errors.not_accepting'));
    }

    public function submitBallot(User $user, Poll $poll): Response
    {
        $participation = $this->participate($user, $poll);

        if ($participation->denied()) {
            return $participation;
        }

        return $poll->acceptsVotesAt()
            ? Response::allow()
            : Response::deny(__('ballots.errors.not_accepting'));
    }

    /**
     * Result visibility is a state check, not a role check: nobody reaches totals
     * before publication — not the owner, and not an administrator.
     *
     * To let admins see unpublished totals, add an admin branch here. Nothing else
     * needs to change, and the tests in ResultSecrecyTest will tell you exactly
     * what promise you have altered.
     */
    public function viewResults(?User $user, Poll $poll): Response
    {
        $view = $this->view($user, $poll);

        if ($view->denied()) {
            return $view;
        }

        return $poll->hasPublishedResults()
            ? Response::allow()
            : Response::deny(__('results.errors.not_published'));
    }

    public function exportResults(User $user, Poll $poll): Response
    {
        return $this->requireOwnerOrAdmin($user, $poll)
            ?? ($poll->hasPublishedResults()
                ? Response::allow()
                : Response::deny(__('results.errors.not_published')));
    }

    /**
     * Whether this person may list every poll on the platform rather than only
     * the ones they own, were invited to, or took part in.
     */
    public function viewAll(User $user): Response
    {
        return $this->isAdmin($user)
            ? Response::allow()
            : Response::deny(__('admin.errors.admin_only'));
    }

    /**
     * Returns a denial when the check fails, or null when it passes.
     */
    private function requireOwnerOrAdmin(User $user, Poll $poll): ?Response
    {
        if (! $poll->isOwnedBy($user) && ! $this->isAdmin($user)) {
            return $this->hidden();
        }

        $verified = $this->requireVerifiedEmail($user);

        return $verified->denied() ? $verified : null;
    }

    private function requireNotCancelled(Poll $poll): ?Response
    {
        return $poll->status === PollStatus::Cancelled
            ? Response::deny(__('polls.errors.invalid_transition', ['status' => $poll->status->label()]))
            : null;
    }

    private function requireVerifiedEmail(User $user): Response
    {
        return $user->hasVerifiedEmail()
            ? Response::allow()
            : Response::deny(__('auth.verify_email.required'));
    }

    private function isAdmin(?User $user): bool
    {
        return $user !== null && $user->isAdmin();
    }

    private function hidden(): Response
    {
        return Response::denyAsNotFound();
    }
}
