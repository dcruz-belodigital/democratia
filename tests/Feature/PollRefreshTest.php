<?php

declare(strict_types=1);

use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\PollInvitation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Manual refresh. Democratia has no live updates, so these fragments are the whole
 * mechanism — and because they render the same partials the full pages include,
 * behind the same gates, most of what matters here is what they refuse.
 */
function refreshStatus(Poll $poll): string
{
    return route('poll.fragments.status', $poll);
}

/*
|--------------------------------------------------------------------------
| Access
|--------------------------------------------------------------------------
*/

it('lets a visitor with no account refresh a public poll', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->create();

    $this->get(refreshStatus($poll))
        ->assertSuccessful()
        ->assertSee($poll->status->label());
});

it('lets a signed-in user refresh a public poll', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->create();

    $this->actingAs(verifiedUser())
        ->get(refreshStatus($poll))
        ->assertSuccessful();
});

it('lets an invited user refresh a private poll', function () {
    $invitee = verifiedUser();
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create();
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($invitee)->get(refreshStatus($poll))->assertSuccessful();
});

it('reports a private poll as missing to somebody not invited', function () {
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create();

    // Not found rather than forbidden: a fragment must not confirm a private poll
    // exists at an address, exactly as the page it came from does not.
    $this->actingAs(verifiedUser())->get(refreshStatus($poll))->assertNotFound();
    $this->get(refreshStatus($poll))->assertNotFound();
    $this->get(route('poll.fragments.options', $poll))->assertNotFound();
});

it('refuses the participation fragment to anybody but the owner', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->voting()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->get(route('poll.fragments.participation', $poll))->assertSuccessful();

    // Turnout is not secret, but it is not public either.
    $this->actingAs(verifiedUser())->get(route('poll.fragments.participation', $poll))->assertNotFound();
    $this->get(route('poll.fragments.participation', $poll))->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| It actually refreshes
|--------------------------------------------------------------------------
*/

it('returns the phase the clock has moved on to, and the action that goes with it', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();

    // Collecting options, with voting due to open in a minute.
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $before = $this->actingAs($voter)->get(refreshStatus($poll))->assertSuccessful();

    $before->assertSee(PollStatus::CollectingOptions->label())
        ->assertDontSee(route('poll.ballot.create', $poll), escape: false);

    // The clock passes the boundary while nobody is looking.
    $this->travelTo(CarbonImmutable::instance($poll->voting_open_at)->addMinute());

    $after = $this->actingAs($voter)->get(refreshStatus($poll))->assertSuccessful();

    // Both the status *and* the action move. A refreshed status beside a stale
    // button would be worse than no refresh at all.
    $after->assertSee(PollStatus::Voting->label())
        ->assertSee(route('poll.ballot.create', $poll), escape: false);

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);
});

it('shows a newly added option after a refresh', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->openToParticipants()->create();
    optionsFor($poll, ['Alpha']);

    $this->get(route('poll.fragments.options', $poll))
        ->assertSuccessful()
        ->assertSee('Alpha')
        ->assertDontSee('Beta');

    optionsFor($poll, ['Beta']);

    $this->get(route('poll.fragments.options', $poll))
        ->assertSuccessful()
        ->assertSee('Beta');
});

it('does not repeat a transition when refreshed repeatedly', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->travelTo(CarbonImmutable::instance($poll->voting_open_at)->addMinute());

    foreach (range(1, 4) as $attempt) {
        $this->get(refreshStatus($poll))->assertSuccessful();
    }

    // One transition, however many times the fragment was asked for.
    expect($poll->activityLogs()->where('event', PollActivityEvent::VotingStarted->value)->count())
        ->toBe(1);
});

it('writes nothing when the poll is already current', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $updatedAt = $poll->updated_at;

    $this->get(refreshStatus($poll))->assertSuccessful();

    // An ordinary refresh of an up-to-date poll must not touch the row.
    expect($poll->fresh()->updated_at->timestamp)->toBe($updatedAt->timestamp);
});

it('leaves ballots alone', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $ballot = $poll->ballots()->sole();
    $ranking = $ballot->preferences()->pluck('rank', 'poll_option_id')->all();

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($voter)->get(refreshStatus($poll))->assertSuccessful();
    }

    expect($poll->ballots()->count())->toBe(1)
        ->and($ballot->fresh()->preferences()->pluck('rank', 'poll_option_id')->all())->toBe($ranking);
});

/*
|--------------------------------------------------------------------------
| Secrecy
|--------------------------------------------------------------------------
*/

it('never exposes a total through a fragment before publication', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    foreach ($voters as $voter) {
        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ]);
    }

    $poll->forceFill(['status' => PollStatus::Closed->value, 'publish_results_automatically' => false])->save();

    foreach (['status', 'options'] as $fragment) {
        $this->actingAs($owner)
            ->get(route('poll.fragments.'.$fragment, $poll))
            ->assertSuccessful()
            ->assertDontSee(__('results.table.points'))
            ->assertDontSee(route('poll.results', $poll), escape: false);
    }

    // The owner's own participation fragment reports turnout, not choices.
    $this->actingAs($owner)
        ->get(route('poll.fragments.participation', $poll))
        ->assertSuccessful()
        ->assertSee((string) 3)
        ->assertDontSee(__('results.table.points'));
});

it('offers the results link through a fragment only once published', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->closed()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->get(refreshStatus($poll))
        ->assertSuccessful()
        ->assertDontSee(route('poll.results', $poll), escape: false);

    $poll->forceFill([
        'status' => PollStatus::ResultsPublished->value,
        'results_published_at' => now(),
    ])->save();

    $this->get(refreshStatus($poll))
        ->assertSuccessful()
        ->assertSee(route('poll.results', $poll), escape: false);
});

/*
|--------------------------------------------------------------------------
| Collections
|--------------------------------------------------------------------------
*/

it('returns only the collection when a collection page is asked for a fragment', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->voting()->create(['title' => 'Distinctive poll']);

    $full = $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();
    $fragment = $this->actingAs($user)
        ->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('dashboard'))
        ->assertSuccessful();

    expect($full->getContent())->toContain('<!DOCTYPE html>')
        ->and($fragment->getContent())->not->toContain('<!DOCTYPE html>')
        ->and($fragment->getContent())->toContain('Distinctive poll');
});

it('preserves filters, sorting, layout and page in a collection refresh', function () {
    $user = verifiedUser();
    Poll::factory()->forOwner($user)->count(3)->voting()->create();
    Poll::factory()->forOwner($user)->draft()->create(['title' => 'Hidden by the filter']);

    $query = ['status' => 'voting', 'sort' => 'title', 'view' => 'list'];

    $fragment = $this->actingAs($user)
        ->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('dashboard', $query))
        ->assertSuccessful();

    // The refresh URL *is* the page URL, so the state cannot drift apart.
    $fragment->assertSee(trans_choice('common.results.count', 3, ['count' => 3]))
        ->assertDontSee('Hidden by the filter')
        ->assertSee(__('polls.list.poll'))
        ->assertSee('sort=title');
});

it('refreshes the public directory without an account', function () {
    Poll::factory()->publicVisibility()->collectingOptions()->create([
        'title' => 'Advertised poll',
        'is_discoverable' => true,
    ]);

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee('Advertised poll')
        ->assertDontSee('<!DOCTYPE html>', escape: false);
});

it('keeps a private poll out of a refreshed directory fragment', function () {
    Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Board decision']);

    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee('Board decision');
});

/*
|--------------------------------------------------------------------------
| The page says it is not live
|--------------------------------------------------------------------------
*/

it('offers a refresh control wherever poll information can go stale', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->publicVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    // Poll page: status and options.
    $this->get(route('poll.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('refresh.poll'))
        ->assertSee(__('refresh.options'));

    // Management page: turnout.
    $this->actingAs($owner)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('refresh.participation'));

    // Collections.
    foreach ([route('dashboard'), route('polls.public.index')] as $route) {
        $this->actingAs($owner)->get($route)->assertSuccessful()->assertSee(__('refresh.polls'));
    }
});

it('does not automatically poll for changes', function () {
    // The absence of automatic refresh is a requirement, not an omission: no
    // interval that issues a request, and no broadcasting client.
    $javascript = file_get_contents(resource_path('js/app.js'));

    expect($javascript)->not->toContain('EventSource')
        ->and($javascript)->not->toContain('WebSocket')
        ->and($javascript)->not->toContain('Echo')
        ->and($javascript)->not->toContain('pusher');

    /*
     * The refresh component keeps no timer at all.
     *
     * It used to hold one, to redraw a relative "updated N minutes ago" label beside the
     * button. That interval issued no request, and this test vouched for it by asserting
     * the comment above it still said so — a proxy for the real requirement. The label is
     * gone, the interval with it, and the requirement is now checkable directly: nothing
     * in this component runs on a clock, so nothing can quietly start fetching on one.
     */
    // `before` on the *first* closing delimiter, not `between`, which runs to the last
    // one in the file and would drag every component defined after this one in with it.
    $component = Str::before(Str::after($javascript, "Alpine.data('refreshRegion'"), '}));');

    expect($component)->not->toContain('setInterval')
        ->and($component)->not->toContain('setTimeout')
        // Still driven by a call, and still the only way the region asks for anything.
        ->and($component)->toContain('async refresh()')
        ->and($component)->toContain('await fetch(');
});

it('serves every fragment in every poll status', function (string $state) {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->{$state}()->create();

    /*
     * A regression guard with a story behind it. A refresh control was reported as
     * failing on screen while every server-side test passed, and the client swallowed
     * the reason — so this asserts the endpoints answer for a poll in *any* state,
     * including the draft and cancelled ones the earlier tests never exercised.
     */
    foreach (['status', 'options', 'participation'] as $fragment) {
        $this->actingAs($owner)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route("poll.fragments.{$fragment}", $poll))
            ->assertSuccessful();
    }
})->with(['draft', 'collectingOptions', 'voting', 'closed', 'cancelled']);

it('refuses a fragment to somebody with no claim on the poll', function () {
    $poll = Poll::factory()->forOwner(verifiedUser())->privateVisibility()->voting()->create();

    // Reported as missing rather than forbidden: whether a private poll exists is not a
    // stranger's business either. This is the status the client logs rather than
    // displays — the reader sees "could not refresh", not a leak about what is there.
    $this->actingAs(verifiedUser())
        ->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->get(route('poll.fragments.participation', $poll))
        ->assertNotFound();
});
