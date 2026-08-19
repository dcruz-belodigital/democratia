<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The authorization matrix, checked directly against the policy so a change in a
 * controller or a hidden button cannot mask a missing rule.
 */
function allows(?User $user, string $ability, mixed $argument): bool
{
    return Gate::forUser($user)->allows($ability, $argument);
}

it('lets any verified user create a poll but nobody else', function () {
    expect(allows(verifiedUser(), 'create', Poll::class))->toBeTrue()
        ->and(allows(unverifiedUser(), 'create', Poll::class))->toBeFalse()
        ->and(allows(null, 'create', Poll::class))->toBeFalse();
});

it('decides who may view a public poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    expect(allows($owner, 'view', $poll))->toBeTrue()
        ->and(allows(verifiedUser(), 'view', $poll))->toBeTrue()
        ->and(allows(null, 'view', $poll))->toBeTrue();
});

it('decides who may view a private poll', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $stranger = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    expect(allows($owner, 'view', $poll))->toBeTrue()
        ->and(allows($invitee, 'view', $poll))->toBeTrue()
        ->and(allows($stranger, 'view', $poll))->toBeFalse()
        ->and(allows(null, 'view', $poll))->toBeFalse();
});

it('reserves poll management for the owner', function () {
    $owner = verifiedUser();
    $stranger = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    foreach (['update', 'manageOptions', 'transition', 'regeneratePublicId', 'viewParticipation'] as $ability) {
        expect(allows($owner, $ability, $poll))->toBeTrue("owner should be allowed to {$ability}")
            ->and(allows($stranger, $ability, $poll))->toBeFalse("stranger should not be allowed to {$ability}")
            ->and(allows(null, $ability, $poll))->toBeFalse("guest should not be allowed to {$ability}");
    }
});

it('allows archiving only a poll that has finished asking something of people', function () {
    $owner = verifiedUser();

    expect(allows($owner, 'archive', Poll::factory()->forOwner($owner)->draft()->create()))->toBeTrue()
        ->and(allows($owner, 'archive', Poll::factory()->forOwner($owner)->closed()->create()))->toBeTrue()
        ->and(allows($owner, 'archive', Poll::factory()->forOwner($owner)->resultsPublished()->create()))->toBeTrue()
        ->and(allows($owner, 'archive', Poll::factory()->forOwner($owner)->cancelled()->create()))->toBeTrue()
        ->and(allows($owner, 'archive', Poll::factory()->forOwner($owner)->collectingOptions()->create()))->toBeFalse()
        ->and(allows($owner, 'archive', Poll::factory()->forOwner($owner)->voting()->create()))->toBeFalse();
});

it('allows restoring an archived poll and nothing else', function () {
    $owner = verifiedUser();
    $archived = Poll::factory()->forOwner($owner)->closed()->archived()->create();
    $live = Poll::factory()->forOwner($owner)->closed()->create();

    expect(allows($owner, 'restore', $archived))->toBeTrue()
        ->and(allows($owner, 'restore', $live))->toBeFalse();
});

/**
 * The rule that looks like an oversight and is the point: an owner may put their
 * poll away, but erasing the votes other people cast in it is not their decision.
 */
it('reserves permanent deletion for administrators, refusing even the owner', function () {
    $owner = verifiedUser();
    $admin = verifiedUser(['role' => UserRole::Admin]);
    $archived = Poll::factory()->forOwner($owner)->resultsPublished()->archived()->create();

    expect(allows($owner, 'forceDelete', $archived))->toBeFalse()
        ->and(allows($admin, 'forceDelete', $archived))->toBeTrue()
        ->and(allows(null, 'forceDelete', $archived))->toBeFalse();

    // An admin may not destroy a poll that has not been put away first.
    expect(allows($admin, 'forceDelete', Poll::factory()->forOwner($owner)->closed()->create()))->toBeFalse();
});

it('refuses every write on an archived poll, for its owner and for an admin alike', function () {
    $owner = verifiedUser();
    $admin = verifiedUser(['role' => UserRole::Admin]);
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->closed()->archived()->create();

    foreach (['update', 'transition', 'manageOptions', 'manageInvitations', 'regeneratePublicId'] as $ability) {
        expect(allows($owner, $ability, $poll))->toBeFalse("owner should not be allowed to {$ability} an archived poll")
            ->and(allows($admin, $ability, $poll))->toBeFalse("admin should not be allowed to {$ability} an archived poll");
    }

    // Reading it is still allowed — it is the only page an archived poll has.
    expect(allows($owner, 'viewParticipation', $poll))->toBeTrue();
});

it('allows option management only before voting starts', function () {
    $owner = verifiedUser();

    expect(allows($owner, 'manageOptions', Poll::factory()->forOwner($owner)->draft()->create()))->toBeTrue()
        ->and(allows($owner, 'manageOptions', Poll::factory()->forOwner($owner)->collectingOptions()->create()))->toBeTrue()
        ->and(allows($owner, 'manageOptions', Poll::factory()->forOwner($owner)->voting()->create()))->toBeFalse()
        ->and(allows($owner, 'manageOptions', Poll::factory()->forOwner($owner)->closed()->create()))->toBeFalse();
});

it('offers invitation management only on private polls', function () {
    $owner = verifiedUser();

    expect(allows($owner, 'manageInvitations', Poll::factory()->forOwner($owner)->privateVisibility()->create()))->toBeTrue()
        ->and(allows($owner, 'manageInvitations', Poll::factory()->forOwner($owner)->publicVisibility()->create()))->toBeFalse();
});

it('requires an account with a confirmed address to participate', function () {
    $poll = Poll::factory()->voting()->create();

    expect(allows(verifiedUser(), 'participate', $poll))->toBeTrue()
        ->and(allows(unverifiedUser(), 'participate', $poll))->toBeFalse()
        // Participation needs an identity the platform can hold to account, so a
        // visitor without one is refused before the policy method is entered.
        ->and(allows(null, 'participate', $poll))->toBeFalse();
});

it('lets a visitor with no account read a public poll but do nothing to it', function () {
    $poll = Poll::factory()->publicVisibility()->voting()->create();

    expect(allows(null, 'view', $poll))->toBeTrue()
        ->and(allows(null, 'participate', $poll))->toBeFalse()
        ->and(allows(null, 'submitBallot', $poll))->toBeFalse()
        ->and(allows(null, 'submitOption', $poll))->toBeFalse();
});

it('lets a visitor with no account read published results', function () {
    $poll = Poll::factory()->publicVisibility()->resultsPublished()->create();

    expect(allows(null, 'viewResults', $poll))->toBeTrue()
        ->and(allows(null, 'viewResults', Poll::factory()->publicVisibility()->closed()->create()))->toBeFalse();
});

it('lets a poll owner vote in their own poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['One', 'Two']);

    expect(allows($owner, 'submitBallot', $poll))->toBeTrue();
});

it('allows a ballot only during the voting phase', function () {
    $owner = verifiedUser();

    expect(allows($owner, 'submitBallot', Poll::factory()->forOwner($owner)->collectingOptions()->create()))->toBeFalse()
        ->and(allows($owner, 'submitBallot', Poll::factory()->forOwner($owner)->voting()->create()))->toBeTrue()
        ->and(allows($owner, 'submitBallot', Poll::factory()->forOwner($owner)->closed()->create()))->toBeFalse()
        ->and(allows($owner, 'submitBallot', Poll::factory()->forOwner($owner)->resultsPublished()->create()))->toBeFalse();
});

it('allows an option submission only when the poll is open to participants', function () {
    $owner = verifiedUser();
    $participant = verifiedUser();

    $open = Poll::factory()->forOwner($owner)->collectingOptions()->openToParticipants()->create();
    $closed = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    expect(allows($participant, 'submitOption', $open))->toBeTrue()
        ->and(allows(null, 'submitOption', $open))->toBeFalse()
        ->and(allows($participant, 'submitOption', $closed))->toBeFalse()
        ->and(allows($owner, 'submitOption', $closed))->toBeTrue();
});

it('withholds results from everybody until they are published, including the owner', function () {
    $owner = verifiedUser();

    foreach (['collectingOptions', 'voting', 'closed'] as $state) {
        $poll = Poll::factory()->forOwner($owner)->{$state}()->create();

        expect(allows($owner, 'viewResults', $poll))->toBeFalse("owner should not see results while {$state}")
            ->and(allows(verifiedUser(), 'viewResults', $poll))->toBeFalse()
            ->and(allows(null, 'viewResults', $poll))->toBeFalse()
            ->and(allows($owner, 'exportResults', $poll))->toBeFalse();
    }
});

it('opens results to everyone who can see the poll once published', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->create();

    expect(allows($owner, 'viewResults', $poll))->toBeTrue()
        ->and(allows(verifiedUser(), 'viewResults', $poll))->toBeTrue()
        ->and(allows(null, 'viewResults', $poll))->toBeTrue()
        ->and(allows($owner, 'exportResults', $poll))->toBeTrue()
        ->and(allows(verifiedUser(), 'exportResults', $poll))->toBeFalse();
});

it('keeps published private results inside the invited group', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->resultsPublished()->create();
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    expect(allows($invitee, 'viewResults', $poll))->toBeTrue()
        ->and(allows(verifiedUser(), 'viewResults', $poll))->toBeFalse()
        ->and(allows(null, 'viewResults', $poll))->toBeFalse();
});

it('admits an administrator to every poll regardless of ownership', function () {
    $admin = User::factory()->admin()->create();

    $private = Poll::factory()->privateVisibility()->collectingOptions()->create();
    $draft = Poll::factory()->draft()->create();

    foreach ([$private, $draft] as $poll) {
        foreach (['view', 'update', 'manageOptions', 'transition', 'regeneratePublicId', 'viewParticipation'] as $ability) {
            expect(allows($admin, $ability, $poll))->toBeTrue("an admin should be allowed to {$ability}");
        }
    }

    expect(allows($admin, 'manageInvitations', $private))->toBeTrue()
        ->and(allows($admin, 'viewAll', Poll::class))->toBeTrue()
        ->and(allows(verifiedUser(), 'viewAll', Poll::class))->toBeFalse();
});

it('still withholds unpublished totals from an administrator', function () {
    $admin = User::factory()->admin()->create();

    foreach (['collectingOptions', 'voting', 'closed'] as $state) {
        $poll = Poll::factory()->{$state}()->create();

        expect(allows($admin, 'viewResults', $poll))->toBeFalse("an admin should not see results while {$state}")
            ->and(allows($admin, 'exportResults', $poll))->toBeFalse();
    }

    $published = Poll::factory()->privateVisibility()->resultsPublished()->create();

    expect(allows($admin, 'viewResults', $published))->toBeTrue()
        ->and(allows($admin, 'exportResults', $published))->toBeTrue();
});

it('still requires an actual invitation before an administrator may vote', function () {
    $admin = User::factory()->admin()->create();
    $private = Poll::factory()->privateVisibility()->voting()->create();
    $public = Poll::factory()->publicVisibility()->voting()->create();

    expect(allows($admin, 'participate', $private))->toBeFalse()
        ->and(allows($admin, 'submitBallot', $private))->toBeFalse()
        // A public poll admits anybody, admin or not.
        ->and(allows($admin, 'participate', $public))->toBeTrue();

    PollInvitation::factory()->create(['poll_id' => $private->getKey(), 'user_id' => $admin->getKey()]);

    expect(allows($admin, 'participate', $private->fresh()))->toBeTrue();
});

it('reserves account administration for administrators', function () {
    $admin = User::factory()->admin()->create();
    $member = verifiedUser();

    expect(allows($admin, 'viewAny', User::class))->toBeTrue()
        ->and(allows($member, 'viewAny', User::class))->toBeFalse()
        ->and(allows(null, 'viewAny', User::class))->toBeFalse()
        ->and(allows($admin, 'updateRole', $member))->toBeTrue()
        ->and(allows($member, 'updateRole', $admin))->toBeFalse()
        // Not on themselves, so an admin cannot lock the platform out.
        ->and(allows($admin, 'updateRole', $admin))->toBeFalse()
        ->and(allows($admin, 'delete', $admin))->toBeFalse()
        ->and(allows($admin, 'delete', $member))->toBeTrue();
});

it('refuses everything on a cancelled poll except viewing it', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->cancelled()->create();

    expect(allows($owner, 'view', $poll))->toBeTrue()
        ->and(allows($owner, 'update', $poll))->toBeFalse()
        ->and(allows($owner, 'submitBallot', $poll))->toBeFalse()
        ->and(allows($owner, 'viewResults', $poll))->toBeFalse()
        ->and(allows($owner, 'regeneratePublicId', $poll))->toBeFalse();
});
