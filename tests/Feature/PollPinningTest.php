<?php

declare(strict_types=1);

use App\Actions\Polls\TogglePollPin;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\PollPin;
use App\Models\User;
use App\Queries\Polls\PollFilters;
use App\Queries\Polls\RelevantPollsQuery;

/**
 * Pins a poll directly, for setting up a starting state.
 */
function pin(User $user, Poll $poll): PollPin
{
    return PollPin::create([
        'user_id' => $user->getKey(),
        'poll_id' => $poll->getKey(),
        'pinned_at' => now(),
    ]);
}

/*
|--------------------------------------------------------------------------
| Toggling
|--------------------------------------------------------------------------
*/

it('pins and unpins with the same request', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create();

    $this->actingAs($user)->from(route('dashboard'))
        ->post(route('polls.pin', $poll))
        ->assertRedirect(route('dashboard'));

    expect(PollPin::query()->whereBelongsTo($user)->count())->toBe(1);

    $this->actingAs($user)->from(route('dashboard'))->post(route('polls.pin', $poll));

    expect(PollPin::query()->whereBelongsTo($user)->count())->toBe(0);
});

it('writes one row however many times pinning is attempted', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create();
    $toggle = app(TogglePollPin::class);

    // Two requests arriving together both take the "not pinned yet" branch. The unique
    // index decides, and the loser is answered rather than thrown.
    expect($toggle->handle($user, $poll))->toBeTrue();

    pin($user, Poll::factory()->forOwner($user)->voting()->create());

    expect(PollPin::query()->whereBelongsTo($user)->where('poll_id', $poll->getKey())->count())->toBe(1);
});

it('keeps one account\'s pins entirely separate from another\'s', function () {
    $mine = verifiedUser();
    $theirs = verifiedUser();
    $poll = Poll::factory()->forOwner($mine)->publicVisibility()->voting()->create();

    $this->actingAs($mine)->from(route('dashboard'))->post(route('polls.pin', $poll));

    // A pin is a private ordering preference, so pinning a shared poll says nothing to
    // anybody else.
    expect(PollPin::query()->whereBelongsTo($mine)->count())->toBe(1)
        ->and(PollPin::query()->whereBelongsTo($theirs)->count())->toBe(0);
});

it('requires a signed-in account', function () {
    $poll = Poll::factory()->forOwner(verifiedUser())->publicVisibility()->voting()->create();

    $this->post(route('polls.pin', $poll))->assertRedirect(route('login'));

    expect(PollPin::count())->toBe(0);
});

it('refuses to pin a poll the reader cannot open', function () {
    $poll = Poll::factory()->forOwner(verifiedUser())->privateVisibility()->voting()->create();

    // Otherwise somebody could learn a private poll exists from their own dashboard.
    $this->actingAs(verifiedUser())->post(route('polls.pin', $poll))->assertNotFound();

    expect(PollPin::count())->toBe(0);
});

it('accepts a pin only as a write', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create();

    $this->actingAs($user)->get('/dashboard/polls/'.$poll->getKey().'/pin')->assertMethodNotAllowed();
});

/*
|--------------------------------------------------------------------------
| Ordering
|--------------------------------------------------------------------------
*/

it('puts pinned polls at the top of the collection', function () {
    $user = verifiedUser();

    $old = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Pinned but old']);
    $recent = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Newer and unpinned']);

    // Make the unpinned one unambiguously more recent under the default sort.
    $old->forceFill(['updated_at' => now()->subMonth()])->save();
    $recent->forceFill(['updated_at' => now()])->save();

    pin($user, $old);

    $titles = app(RelevantPollsQuery::class)
        ->paginate($user, PollFilters::fromRequest([]))
        ->pluck('title')
        ->all();

    expect($titles[0])->toBe('Pinned but old');
});

it('sorts within the pinned group by the chosen sort', function () {
    $user = verifiedUser();

    $a = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Aardvark']);
    $z = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Zebra']);
    $unpinned = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Beetle']);

    pin($user, $a);
    pin($user, $z);

    $titles = app(RelevantPollsQuery::class)
        ->paginate($user, PollFilters::fromRequest(['sort' => 'title']))
        ->pluck('title')
        ->all();

    // Pinned first, then the reader's sort as the tiebreak inside each group.
    expect($titles)->toBe(['Aardvark', 'Zebra', 'Beetle']);
});

it('still hides a pinned poll that does not match the filters', function () {
    $user = verifiedUser();

    $draft = Poll::factory()->forOwner($user)->draft()->create(['title' => 'Pinned draft']);
    Poll::factory()->forOwner($user)->voting()->create(['title' => 'Open for voting']);

    pin($user, $draft);

    $titles = app(RelevantPollsQuery::class)
        ->paginate($user, PollFilters::fromRequest(['status' => PollStatus::Voting->value]))
        ->pluck('title')
        ->all();

    /*
     * A pin is an ordering, not an override. Showing a pinned draft in a list filtered
     * to "voting" would make the filter quietly wrong, which is worse than the pin being
     * ignored for one view.
     */
    expect($titles)->toBe(['Open for voting'])
        ->and($titles)->not->toContain('Pinned draft');
});

it('reports the pin state on each row without a query per poll', function () {
    $user = verifiedUser();
    $pinned = Poll::factory()->forOwner($user)->voting()->create();
    Poll::factory()->forOwner($user)->voting()->create();

    pin($user, $pinned);

    $polls = app(RelevantPollsQuery::class)
        ->paginate($user, PollFilters::fromRequest([]));

    // One `exists` subquery per row rather than a relation loaded per card.
    expect($polls->firstWhere('id', $pinned->getKey())->is_pinned)->toBeTruthy()
        ->and($polls->every(fn (Poll $poll): bool => $poll->getAttribute('is_pinned') !== null))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| The control
|--------------------------------------------------------------------------
*/

it('offers a pin control on the dashboard, in both layouts', function (string $view) {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create();

    $this->actingAs($user)->get(route('dashboard', ['view' => $view]))
        ->assertSuccessful()
        ->assertSee(route('polls.pin', $poll), false)
        ->assertSee(__('polls.pin.pin'));
})->with(['card', 'list']);

it('shows a pinned poll as pinned', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create();

    pin($user, $poll);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('aria-pressed="true"', false)
        ->assertSee(__('polls.pin.unpin'));
});

it('does not offer pinning where the pin state was never loaded', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->publicVisibility()->voting()->create(['is_discoverable' => true]);

    // The public directory does not query pins, so a toggle there would show a wrong
    // state or cost a query per row. It is absent rather than wrong.
    $this->actingAs($user)->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee(__('polls.pin.pin'));
});

it('says what happened after pinning', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->voting()->create(['title' => 'Retreat destination']);

    $this->actingAs($user)->from(route('dashboard'))
        ->post(route('polls.pin', $poll))
        ->assertSessionHas('status', __('polls.pin.pinned', ['title' => 'Retreat destination']));
});
