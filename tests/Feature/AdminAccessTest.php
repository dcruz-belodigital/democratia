<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Enums\UserRole;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

function adminUser(array $attributes = []): User
{
    return User::factory()->admin()->create($attributes);
}

/*
|--------------------------------------------------------------------------
| The role itself
|--------------------------------------------------------------------------
*/

it('makes every new account a member', function () {
    $user = verifiedUser();

    expect($user->role())->toBe(UserRole::Member)
        ->and($user->isAdmin())->toBeFalse();
});

it('defaults an unsaved account to member', function () {
    expect((new User)->role())->toBe(UserRole::Member);
});

it('never lets a form grant the admin role', function () {
    // Registration and the profile form both pass validated input straight to the
    // model, so `role` must be outside the fillable list.
    $this->post(route('register'), [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
        'role' => 'admin',
    ]);

    expect(User::whereEmail('sneaky@example.test')->sole()->isAdmin())->toBeFalse();

    $member = verifiedUser();

    $this->actingAs($member)->put(route('profile.update'), [
        'name' => $member->name,
        'email' => $member->email,
        'role' => 'admin',
    ]);

    expect($member->fresh()->isAdmin())->toBeFalse();

    expect((new User)->fill(['role' => UserRole::Admin->value])->role())->toBe(UserRole::Member);
});

/*
|--------------------------------------------------------------------------
| Reaching the administration area
|--------------------------------------------------------------------------
*/

it('opens the administration area to an admin', function () {
    $this->actingAs(adminUser())
        ->get(route('admin.index'))
        ->assertSuccessful()
        ->assertSee(__('admin.heading'))
        ->assertSee(__('admin.overview.secrecy_note'));
});

it('closes the administration area to a member', function (string $route) {
    $this->actingAs(verifiedUser())->get($route)->assertForbidden();
})->with(fn () => [
    [fn () => route('admin.index')],
    [fn () => route('admin.users.index')],
]);

it('closes the administration area to a guest', function () {
    $this->get(route('admin.index'))->assertRedirect(route('login'));
});

it('closes administrative writes to a member', function () {
    $member = verifiedUser();
    $target = verifiedUser();

    $this->actingAs($member)
        ->put(route('admin.users.role.update', $target), ['role' => 'admin'])
        ->assertForbidden();

    $this->actingAs($member)->post(route('admin.users.verify', $target))->assertForbidden();
    $this->actingAs($member)->delete(route('admin.users.destroy', $target))->assertForbidden();

    expect($target->fresh()->isAdmin())->toBeFalse();
});

it('shows the admin link in the navigation only to admins', function () {
    $this->actingAs(adminUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(route('admin.index'), escape: false);

    $this->actingAs(verifiedUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee(route('admin.index'), escape: false);
});

/*
|--------------------------------------------------------------------------
| Managing accounts
|--------------------------------------------------------------------------
*/

it('lists every account with its counts', function () {
    $admin = adminUser(['name' => 'Aaron Admin']);
    $member = verifiedUser(['name' => 'Mary Member']);
    Poll::factory()->forOwner($member)->draft()->create();

    $response = $this->actingAs($admin)->get(route('admin.users.index'))->assertSuccessful();

    $response->assertSee('Aaron Admin')
        ->assertSee('Mary Member')
        ->assertSee($member->email)
        ->assertSee(UserRole::Admin->label())
        ->assertSee(trans_choice('admin.users.filters.results_count', 2, ['count' => 2]));
});

it('filters accounts by role, confirmation and search term', function () {
    $admin = adminUser(['name' => 'Aaron Admin']);
    verifiedUser(['name' => 'Mary Member']);
    unverifiedUser(['name' => 'Ned Newcomer']);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'admin']))
        ->assertSee('Aaron Admin')
        ->assertDontSee('Mary Member');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['verified' => 'no']))
        ->assertSee('Ned Newcomer')
        ->assertDontSee('Mary Member');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['term' => 'mary']))
        ->assertSee('Mary Member')
        ->assertDontSee('Ned Newcomer');
});

it('shows an account in detail', function () {
    $admin = adminUser();
    $member = verifiedUser(['name' => 'Mary Member']);
    Poll::factory()->forOwner($member)->draft()->create(['title' => 'Her draft poll']);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $member))
        ->assertSuccessful()
        ->assertSee('Mary Member')
        ->assertSee(__('admin.users.owned_polls'))
        ->assertSee('Her draft poll')
        ->assertSee(__('admin.users.role_section'));
});

it('promotes and demotes an account', function () {
    $admin = adminUser();
    $member = verifiedUser(['name' => 'Mary Member']);

    $this->actingAs($admin)
        ->from(route('admin.users.show', $member))
        ->put(route('admin.users.role.update', $member), ['role' => 'admin'])
        ->assertSessionHas('status', __('admin.users.role_updated', ['name' => 'Mary Member']));

    expect($member->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $member), ['role' => 'member']);

    expect($member->fresh()->isAdmin())->toBeFalse();
});

it('rejects an unknown role', function () {
    $admin = adminUser();
    $member = verifiedUser();

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $member), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');

    expect($member->fresh()->isAdmin())->toBeFalse();
});

it('refuses to let an admin change their own role', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $admin), ['role' => 'member'])
        ->assertForbidden();

    expect($admin->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.users.show', $admin))
        ->assertSuccessful()
        ->assertSee(__('admin.errors.cannot_change_own_role'));
});

it('confirms an address on somebody\'s behalf', function () {
    $admin = adminUser();
    $member = unverifiedUser(['name' => 'Ned Newcomer']);

    $this->actingAs($admin)
        ->from(route('admin.users.show', $member))
        ->post(route('admin.users.verify', $member))
        ->assertSessionHas('status', __('admin.users.email_verified', ['name' => 'Ned Newcomer']));

    expect($member->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('refuses to confirm an address that is already confirmed', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->post(route('admin.users.verify', verifiedUser()))
        ->assertForbidden();
});

it('deletes an account that holds no records', function () {
    $admin = adminUser();
    $member = verifiedUser(['name' => 'Mary Member']);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $member))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', __('admin.users.deleted', ['name' => 'Mary Member']));

    expect(User::whereKey($member->getKey())->exists())->toBeFalse();
});

it('refuses to delete an account that owns a poll or has voted', function () {
    $admin = adminUser();

    $owner = verifiedUser();
    Poll::factory()->forOwner($owner)->draft()->create();

    $voter = verifiedUser();
    $poll = Poll::factory()->voting()->create();
    participantFor($poll, $voter);

    foreach ([$owner, $voter] as $target) {
        $this->actingAs($admin)->delete(route('admin.users.destroy', $target))->assertForbidden();

        expect(User::whereKey($target->getKey())->exists())->toBeTrue();
    }
});

it('refuses to let an admin delete themselves', function () {
    $admin = adminUser();

    $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();

    expect(User::whereKey($admin->getKey())->exists())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Seeing and managing every poll
|--------------------------------------------------------------------------
*/

it('lists every poll on the platform under the admin scope', function () {
    $admin = adminUser();

    Poll::factory()->collectingOptions()->create(['title' => 'Somebody else public']);
    Poll::factory()->privateVisibility()->voting()->create(['title' => 'Somebody else private']);
    Poll::factory()->draft()->create(['title' => 'Somebody else draft']);

    // An admin's own dashboard is still personal: it is their collection, not
    // the platform's, and no query parameter widens it.
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('Somebody else public');

    $this->actingAs($admin)
        ->get(route('admin.polls.index'))
        ->assertSuccessful()
        ->assertSee('Somebody else public')
        ->assertSee('Somebody else private')
        ->assertSee('Somebody else draft');
});

it('refuses the platform-wide poll list to a member', function () {
    Poll::factory()->collectingOptions()->create(['title' => 'Somebody else public']);

    $this->actingAs(verifiedUser())
        ->get(route('admin.polls.index'))
        ->assertForbidden();
});

it('offers the platform-wide poll list only to admins', function () {
    $this->actingAs(adminUser())
        ->get(route('admin.index'))
        ->assertSuccessful()
        ->assertSee(__('admin.nav.all_polls'));

    $this->actingAs(verifiedUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee(__('admin.nav.all_polls'));
});

it('reaches the management pages of a poll it does not own', function () {
    $admin = adminUser();
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Not mine']);

    foreach ([
        route('polls.show', $poll),
        route('polls.edit', $poll),
        route('polls.options.index', $poll),
        route('polls.invitations.index', $poll),
        route('poll.show', $poll),
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertSuccessful();
    }
});

it('says plainly when an admin is looking at somebody else\'s poll', function () {
    $admin = adminUser();
    $poll = Poll::factory()->collectingOptions()->create();

    $this->actingAs($admin)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('admin.polls.admin_notice'));

    $own = Poll::factory()->forOwner($admin)->collectingOptions()->create();

    $this->actingAs($admin)
        ->get(route('polls.show', $own))
        ->assertSuccessful()
        ->assertDontSee(__('admin.polls.admin_notice'));
});

it('manages the lifecycle of a poll it does not own', function () {
    Notification::fake();

    $admin = adminUser();
    $poll = Poll::factory()->draft()->create();

    $this->actingAs($admin)
        ->from(route('polls.show', $poll))
        ->post(route('polls.transitions.store', ['poll' => $poll, 'transition' => 'publish']))
        ->assertSessionHas('status', __('polls.transitions.publish.done'));

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);
});

it('curates the options of a poll it does not own', function () {
    $admin = adminUser();
    $poll = Poll::factory()->collectingOptions()->create();

    $this->actingAs($admin)
        ->from(route('polls.options.index', $poll))
        ->post(route('polls.options.store', $poll), [
            'subject' => 'Added by an administrator',
            'description' => 'Curated on behalf of the organiser.',
            'submitted_by_name' => $admin->name,
        ])
        ->assertSessionHas('status', __('options.add.added'));

    expect($poll->options()->count())->toBe(1);
});

it('invites people to a private poll it does not own', function () {
    Notification::fake();

    $admin = adminUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create();

    $this->actingAs($admin)
        ->post(route('polls.invitations.store', $poll), ['invitee_ids' => [$invitee->getKey()]])
        ->assertSessionHasNoErrors();

    expect($poll->invitations()->count())->toBe(1);
});

it('archives another owner\'s finished poll but not one still running', function () {
    $admin = adminUser();

    $draft = Poll::factory()->draft()->create();
    $live = Poll::factory()->voting()->create();

    $this->actingAs($admin)->delete(route('polls.archive', $draft))->assertRedirect(route('dashboard'));
    $this->actingAs($admin)->delete(route('polls.archive', $live))->assertForbidden();

    expect(Poll::whereKey($draft->getKey())->exists())->toBeFalse()
        ->and(Poll::withTrashed()->whereKey($draft->getKey())->exists())->toBeTrue()
        ->and(Poll::whereKey($live->getKey())->exists())->toBeTrue();
});

/**
 * The only power an administrator has over a poll that its own owner does not.
 */
it('destroys an archived poll for good, which its owner may not', function () {
    $admin = adminUser();
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->archived()->create();

    $this->actingAs($owner)->delete(route('polls.purge', $poll))->assertForbidden();

    expect(Poll::withTrashed()->whereKey($poll->getKey())->exists())->toBeTrue();

    $this->actingAs($admin)->delete(route('polls.purge', $poll))->assertRedirect(route('dashboard'));

    expect(Poll::withTrashed()->whereKey($poll->getKey())->exists())->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| The two rules that still apply to an admin
|--------------------------------------------------------------------------
*/

it('withholds unpublished results from an admin, exactly as from an owner', function (string $state) {
    $admin = adminUser();
    $poll = Poll::factory()->{$state}()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($admin)->get(route('poll.results', $poll))->assertForbidden();
    $this->actingAs($admin)->get(route('polls.results.show', $poll))->assertForbidden();
    $this->actingAs($admin)->get(route('polls.results.export', $poll))->assertForbidden();

    expect(Gate::forUser($admin)->allows('viewResults', $poll))->toBeFalse();
})->with([['voting'], ['closed']]);

it('shows a published result of any poll to an admin', function () {
    $admin = adminUser();
    $poll = Poll::factory()->privateVisibility()->resultsPublished()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($admin)->get(route('poll.results', $poll))->assertSuccessful();
    $this->actingAs($admin)->get(route('polls.results.show', $poll))->assertSuccessful();
    $this->actingAs($admin)->get(route('polls.results.export', $poll))->assertSuccessful();
});

it('does not let an admin vote in a private poll they were not invited to', function () {
    $admin = adminUser();
    $poll = Poll::factory()->privateVisibility()->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    expect(Gate::forUser($admin)->allows('participate', $poll))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('submitBallot', $poll))->toBeFalse();

    $this->actingAs($admin)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ])
        ->assertNotFound();

    expect($poll->ballots()->count())->toBe(0);
});

it('lets an admin vote once they are actually invited', function () {
    $admin = adminUser();
    $poll = Poll::factory()->privateVisibility()->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $admin->getKey()]);

    $this->actingAs($admin)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ])
        ->assertRedirect(route('poll.receipt', $poll));

    expect($poll->ballots()->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Presentation
|--------------------------------------------------------------------------
*/

it('renders the administration area in both locales', function (string $locale) {
    $admin = adminUser(['locale' => $locale]);
    $member = verifiedUser();

    foreach ([
        route('admin.index'),
        route('admin.users.index'),
        route('admin.users.show', $member),
    ] as $url) {
        $this->actingAs($admin)->get($url)->assertSuccessful();
    }
})->with([['en'], ['pt-PT']]);

it('keeps the account list query count flat as accounts are added', function () {
    $admin = adminUser();

    $measure = function () use ($admin): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertSuccessful();

        $count = count(DB::getRawQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    User::factory()->count(3)->create();
    $withThree = $measure();

    User::factory()->count(9)->create();

    expect($measure())->toBe($withThree);
});
