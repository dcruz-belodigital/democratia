<?php

declare(strict_types=1);

use App\Actions\Users\DeleteUser;
use App\Enums\PointRule;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Enums\UserRole;
use App\Exceptions\UserCannotBeDeleted;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\PollPin;
use App\Models\User;
use App\Queries\Platform\PlatformOverview;
use App\Queries\Rankings\RankingParticipation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Archiving, restoring, and the one thing only an administrator may do.
 *
 * Archiving is the application's first soft delete, so a good half of what is
 * tested here is not the feature but its blast radius: the queries that must keep
 * counting archived polls, the pages that must stop showing them, and the two
 * places where a global scope silently turns a correct answer into a wrong one.
 */
function archivedPoll(User $owner, string $state = 'resultsPublished'): Poll
{
    return Poll::factory()->forOwner($owner)->{$state}()->archived()->create();
}

function adminAccount(): User
{
    return verifiedUser(['role' => UserRole::Admin]);
}

/*
|--------------------------------------------------------------------------
| Archiving
|--------------------------------------------------------------------------
*/

it('takes an archived poll out of every list and off its own link', function () {
    $owner = verifiedUser();
    $participant = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->create([
        'is_discoverable' => true,
        'title' => 'Where should the picnic be?',
    ]);
    participantFor($poll, $participant);

    $this->actingAs($owner)
        ->delete(route('polls.archive', $poll))
        ->assertRedirect(route('dashboard'));

    // The owner's own dashboard, the public directory, and the participant's link.
    $this->actingAs($owner)->get(route('dashboard'))->assertDontSee('Where should the picnic be?');
    $this->get(route('polls.public.index'))->assertDontSee('Where should the picnic be?');
    $this->actingAs($participant)->get(route('dashboard'))->assertDontSee('Where should the picnic be?');
    $this->actingAs($participant)->get(route('poll.show', $poll))->assertNotFound();
    $this->actingAs($participant)->get(route('poll.results', $poll))->assertNotFound();
    $this->get(route('poll.show', $poll))->assertNotFound();
});

it('hides an archived poll from the platform-wide admin list too', function () {
    $admin = adminAccount();
    $poll = Poll::factory()->closed()->archived()->create(['title' => 'Put away already']);

    $this->actingAs($admin)->get(route('admin.polls.index'))->assertDontSee('Put away already');
});

it('archives only a poll that has stopped asking something of people', function (string $state, bool $archivable) {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->{$state}()->create();

    $response = $this->actingAs($owner)->delete(route('polls.archive', $poll));

    if ($archivable) {
        $response->assertRedirect(route('dashboard'));
    } else {
        $response->assertForbidden();
    }

    expect($poll->fresh()?->trashed() ?? Poll::withTrashed()->find($poll->getKey())->trashed())->toBe($archivable);
})->with([
    'draft' => ['draft', true],
    'closed' => ['closed', true],
    'results published' => ['resultsPublished', true],
    'cancelled' => ['cancelled', true],
    'collecting options' => ['collectingOptions', false],
    'voting' => ['voting', false],
]);

it('records the archiving in the poll\'s activity', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create();

    $this->actingAs($owner)->delete(route('polls.archive', $poll));

    $entry = $poll->activityLogs()->where('event', PollActivityEvent::PollArchived->value)->sole();

    expect($entry->metadata['status'])->toBe(PollStatus::Closed->value)
        ->and($entry->actor_user_id)->toBe($owner->getKey());
});

/*
|--------------------------------------------------------------------------
| An archived poll is inert, not merely hidden
|--------------------------------------------------------------------------
*/

it('still shows an archived poll to its owner, as the only page it has', function () {
    $owner = verifiedUser();
    $poll = archivedPoll($owner);

    $this->actingAs($owner)->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('polls.archive.banner_title'))
        ->assertSee(__('polls.archive.restore_action'))
        // Every other page binds through the default scope, so a link to one would
        // be a link to a 404. None may be offered.
        ->assertDontSee(route('polls.edit', $poll))
        ->assertDontSee(route('polls.results.show', $poll))
        ->assertDontSee(route('polls.options.index', $poll));
});

/**
 * Two independent refusals, and this asserts the outer one.
 *
 * Every mutating route binds `{poll}` through the default scope, so an archived
 * poll cannot even be resolved and the request never reaches a policy — 404, not
 * 403. The policy's own `requireNotArchived` is the inner guard, for `polls.show`,
 * which does bind with `withTrashed()`; PollPolicyTest asserts that half.
 */
it('cannot even resolve an archived poll on a route that would change it', function () {
    $owner = verifiedUser();
    $poll = archivedPoll($owner, 'closed');

    $this->actingAs($owner)->put(route('polls.update', $poll), pollPayload())->assertNotFound();
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::PublishResults->value,
    ]))->assertNotFound();
    $this->actingAs($owner)->post(route('polls.public-id.update', $poll))->assertNotFound();
    $this->actingAs($owner)->get(route('polls.edit', $poll))->assertNotFound();

    expect(Poll::withTrashed()->find($poll->getKey())->status)->toBe(PollStatus::Closed);
});

it('leaves an archived poll alone when the scheduler runs', function () {
    $owner = verifiedUser();

    // Closed, publishing automatically: the one shape the reconciler would move.
    $poll = Poll::factory()->forOwner($owner)->closed()->archived()->create([
        'publish_results_automatically' => true,
    ]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect(Poll::withTrashed()->find($poll->getKey())->status)->toBe(PollStatus::Closed);
});

/**
 * The archived list reconciles the polls on its page, and TransitionPoll re-reads
 * the row through a scoped query. Without a guard this page — the one page whose
 * whole job is archived polls — is the only page that cannot show them.
 */
it('renders the archived list without falling over a poll the reconciler would move', function () {
    $owner = verifiedUser();
    Poll::factory()->forOwner($owner)->closed()->archived()->create([
        'publish_results_automatically' => true,
        'title' => 'Overdue for publication',
    ]);

    $this->actingAs($owner)->get(route('dashboard', ['archive' => 'archived']))
        ->assertSuccessful()
        ->assertSee('Overdue for publication');
});

/*
|--------------------------------------------------------------------------
| Restoring
|--------------------------------------------------------------------------
*/

it('brings a poll back with everything it had', function () {
    $owner = verifiedUser();
    $participant = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create(['title' => 'Back again']);
    $options = optionsFor($poll, ['Porto', 'Lisboa']);
    participantFor($poll, $participant);
    PollPin::create([
        'poll_id' => $poll->getKey(),
        'user_id' => $owner->getKey(),
        'pinned_at' => CarbonImmutable::now(),
    ]);

    $this->actingAs($owner)->delete(route('polls.archive', $poll));
    $this->actingAs($owner)->post(route('polls.restore', $poll))->assertRedirect(route('polls.show', $poll));

    $restored = $poll->fresh();

    expect($restored->trashed())->toBeFalse()
        ->and($restored->options()->count())->toBe(count($options))
        ->and($restored->participants()->count())->toBe(1)
        ->and(PollPin::where('poll_id', $poll->getKey())->exists())->toBeTrue();

    $this->actingAs($owner)->get(route('dashboard'))->assertSee('Back again');
    $this->actingAs($participant)->get(route('poll.show', $poll))->assertSuccessful();
});

it('catches a restored poll up with the clock it missed', function () {
    $owner = verifiedUser();

    // Closed with automatic publication: while it was away its results fell due.
    $poll = Poll::factory()->forOwner($owner)->closed()->archived()->create([
        'publish_results_automatically' => true,
    ]);

    $this->actingAs($owner)->post(route('polls.restore', $poll));

    expect($poll->fresh()->status)->toBe(PollStatus::ResultsPublished);
});

it('refuses to restore a poll that was never archived', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create();

    $this->actingAs($owner)->post(route('polls.restore', $poll))->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| Permanent deletion
|--------------------------------------------------------------------------
*/

it('refuses the owner a permanent deletion, with a reason rather than a blank page', function () {
    $owner = verifiedUser();
    $poll = archivedPoll($owner);

    // 403, specifically — `denyAsNotFound()` would satisfy a looser assertion while
    // telling the owner their own poll had vanished.
    $this->actingAs($owner)->delete(route('polls.purge', $poll))->assertStatus(403);

    expect(Poll::withTrashed()->whereKey($poll->getKey())->exists())->toBeTrue();
});

it('refuses an admin a permanent deletion until the poll is archived', function () {
    $poll = Poll::factory()->resultsPublished()->create();

    $this->actingAs(adminAccount())->delete(route('polls.purge', $poll))->assertForbidden();

    expect(Poll::whereKey($poll->getKey())->exists())->toBeTrue();
});

/**
 * The regression that matters most. Every foreign key into `polls` cascades, but
 * ballot rows hold RESTRICT references to the options they name — so a poll that
 * ever took a vote cannot be removed by a plain delete, and the order PurgePoll
 * walks is the only one that works.
 */
it('destroys an archived poll that has real votes in it, and everything beneath it', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, $voters, $options);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $voters[0]->getKey()]);
    PollPin::create([
        'poll_id' => $poll->getKey(),
        'user_id' => $owner->getKey(),
        'pinned_at' => CarbonImmutable::now(),
    ]);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    $id = (int) $poll->getKey();
    $optionIds = array_map(fn ($option): int => (int) $option->getKey(), array_values($options));

    $this->actingAs($owner)->delete(route('polls.archive', $poll));
    $this->actingAs(adminAccount())->delete(route('polls.purge', $poll))->assertRedirect(route('dashboard'));

    expect(Poll::withTrashed()->whereKey($id)->exists())->toBeFalse()
        ->and(DB::table('ballots')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('poll_options')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('participants')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('poll_invitations')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('poll_activity_logs')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('poll_pins')->where('poll_id', $id)->count())->toBe(0)
        ->and(DB::table('ballot_preferences')->whereIn('poll_option_id', $optionIds)->count())->toBe(0);
});

it('takes back the points the poll paid out, without leaving a balance it cannot explain', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    $balance = fn (User $user, PointRule $rule): int => (int) PointTransaction::query()
        ->whereBelongsTo($user)
        ->where('rule', $rule->value)
        ->sum('points');

    expect($balance($voters[0], PointRule::BallotCompleted))->toBe(3);

    $this->actingAs($owner)->delete(route('polls.archive', $poll));
    $this->actingAs(adminAccount())->delete(route('polls.purge', $poll));

    expect($balance($voters[0], PointRule::BallotCompleted))->toBe(0)
        ->and($balance($owner, PointRule::PollCompleted))->toBe(0);

    // The ledger still adds up to the cached balances, and the rebuild agrees.
    $before = User::whereKey($voters[0]->getKey())->value('points_balance');
    $this->artisan('points:rebuild-balances')->assertSuccessful();

    expect(User::whereKey($voters[0]->getKey())->value('points_balance'))->toBe($before);
});

it('does not debit twice when a cancelled poll is later destroyed', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    // Manual publication, so closing leaves the poll at `closed` — a poll that has
    // already moved on to `results_published` cannot be cancelled at all.
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa'], ['publish_results_automatically' => false]);
    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]))->assertSessionHasNoErrors();
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]))->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::Cancelled);

    $admin = adminAccount();
    $afterCancel = (int) PointTransaction::sum('points');

    $this->actingAs($owner)->delete(route('polls.archive', $poll));
    $this->actingAs($admin)->delete(route('polls.purge', $poll));

    expect((int) PointTransaction::sum('points'))->toBe($afterCancel);
});

/*
|--------------------------------------------------------------------------
| What archiving must not quietly change
|--------------------------------------------------------------------------
*/

it('still refuses to delete an account whose only polls are archived', function () {
    $owner = verifiedUser();
    Poll::factory()->forOwner($owner)->closed()->archived()->create();

    // The database would refuse this anyway — `polls.owner_id` is RESTRICT — so the
    // question is only whether the refusal is a domain error or a 500.
    expect($owner->fresh()->isDeletable())->toBeFalse()
        ->and(fn () => app(DeleteUser::class)->handle($owner->fresh(), adminAccount()))
        ->toThrow(UserCannotBeDeleted::class);
});

it('keeps counting an archived poll where the number is about the past', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create();

    $overview = app(PlatformOverview::class);
    $participation = app(RankingParticipation::class);

    $totalBefore = $overview->summary()['polls']['total'];
    $runBefore = $participation->for([(int) $owner->getKey()])[(int) $owner->getKey()]['polls'];

    $this->actingAs($owner)->delete(route('polls.archive', $poll));

    $after = $overview->summary();

    expect($after['polls']['total'])->toBe($totalBefore)
        ->and($after['polls']['archived'])->toBe(1)
        ->and($participation->for([(int) $owner->getKey()])[(int) $owner->getKey()]['polls'])->toBe($runBefore);
});

it('does not let a visitor ask the public directory for archived polls', function () {
    Poll::factory()->closed()->archived()->create([
        'is_discoverable' => true,
        'title' => 'Not yours to see',
    ]);

    $this->get(route('polls.public.index', ['archive' => 'archived']))
        ->assertSuccessful()
        ->assertDontSee('Not yours to see');
});
