<?php

declare(strict_types=1);

use App\Models\Poll;
use App\Models\PollInvitation;

/**
 * The public directory is the only page that shows one person's polls to another,
 * so most of what follows is about what must *not* appear on it.
 */
function discoverablePoll(array $attributes = []): Poll
{
    return Poll::factory()
        ->publicVisibility()
        ->collectingOptions()
        ->create(array_merge(['is_discoverable' => true], $attributes));
}

it('is readable without an account', function () {
    discoverablePoll(['title' => 'Where should the retreat be?']);

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee(__('polls.public.heading'))
        ->assertSee('Where should the retreat be?');
});

it('lists a public poll only once its owner asks for it to be advertised', function () {
    discoverablePoll(['title' => 'Advertised poll']);
    Poll::factory()->publicVisibility()->collectingOptions()->create([
        'title' => 'Link only poll',
        'is_discoverable' => false,
    ]);

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee('Advertised poll')
        ->assertDontSee('Link only poll');
});

it('still lets a link-only public poll be read by anyone holding the link', function () {
    $poll = Poll::factory()->publicVisibility()->collectingOptions()->create([
        'title' => 'Link only poll',
        'is_discoverable' => false,
    ]);

    // Not listed is not the same as not readable: this is the whole point of
    // separating discoverability from visibility.
    $this->get(route('poll.show', $poll))
        ->assertSuccessful()
        ->assertSee('Link only poll');
});

it('never lists a private poll, however it is marked in the database', function () {
    // Forced past the form, which refuses this combination, to prove the query
    // and not merely the form is what keeps a private poll out of the directory.
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Board decision']);
    $poll->forceFill(['is_discoverable' => true])->save();

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee('Board decision');
});

it('refuses to make a private poll discoverable through the form', function () {
    $owner = verifiedUser();

    $this->actingAs($owner)->post(route('polls.store'), pollPayload([
        'title' => 'Board decision',
        'visibility' => 'private',
        'is_discoverable' => '1',
    ]))->assertSessionHasNoErrors();

    expect(Poll::sole()->is_discoverable)->toBeFalse();
});

it('never lists a draft, even a discoverable public one', function () {
    $poll = Poll::factory()->publicVisibility()->draft()->create(['title' => 'Unfinished poll']);
    $poll->forceFill(['is_discoverable' => true])->save();

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee('Unfinished poll');
});

it('does not leak a private poll through search', function () {
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Distinctive secret']);
    $poll->forceFill(['is_discoverable' => true])->save();

    $this->get(route('polls.public.index', ['term' => 'Distinctive']))
        ->assertSuccessful()
        ->assertDontSee('Distinctive secret')
        ->assertSee(trans_choice('common.results.count', 0, ['count' => 0]));
});

it('counts only listed polls in its total', function () {
    discoverablePoll();
    discoverablePoll();
    Poll::factory()->publicVisibility()->collectingOptions()->create(['is_discoverable' => false]);
    Poll::factory()->privateVisibility()->collectingOptions()->create();

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee(trans_choice('common.results.count', 2, ['count' => 2]));
});

it('does not offer a visitor the reader-specific filters', function () {
    discoverablePoll();

    // Role and participation only mean something for a personal collection.
    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee(__('common.filters.role'))
        ->assertDontSee(__('common.filters.participation'));
});

it('ignores a reader-specific filter smuggled into the query string', function () {
    discoverablePoll(['title' => 'Advertised poll']);

    // A visitor owns nothing, so honouring this would empty the directory.
    $this->get(route('polls.public.index', ['role' => 'owner']))
        ->assertSuccessful()
        ->assertSee('Advertised poll');
});

it('filters, sorts and paginates for a visitor', function () {
    foreach (range(1, 14) as $index) {
        discoverablePoll(['title' => 'Collecting poll '.$index]);
    }

    Poll::factory()->publicVisibility()->voting()->create([
        'title' => 'Distinctive voting poll',
        'is_discoverable' => true,
    ]);

    $this->get(route('polls.public.index', ['status' => 'voting']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll')
        ->assertSee(trans_choice('common.results.count', 1, ['count' => 1]));

    $this->get(route('polls.public.index', ['term' => 'Distinctive']))
        ->assertSuccessful()
        ->assertSee('Distinctive voting poll');

    $this->get(route('polls.public.index', ['sort' => 'title', 'page' => 2]))
        ->assertSuccessful();
});

it('offers both layouts to a visitor and remembers the choice in a cookie', function () {
    discoverablePoll(['title' => 'Advertised poll']);

    $response = $this->get(route('polls.public.index', ['view' => 'list']))
        ->assertSuccessful()
        ->assertSee(__('polls.list.poll'));

    expect($response->getCookie(config('democratia.view_cookie.name'))?->getValue())->toBe('list');
});

it('says plainly that it is not a complete index of the platform', function () {
    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee(__('polls.public.directory_note'));
});

it('offers a visitor no way to act on a poll it lists', function () {
    $poll = discoverablePoll();

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee(route('poll.ballot.create', $poll), escape: false)
        ->assertDontSee(route('polls.create'), escape: false);
});

it('keeps an invited private poll out of the directory for its own invitee', function () {
    $invitee = verifiedUser();
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Board decision']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    // They may read it, and it is on their dashboard — but the public directory
    // lists public polls, and being entitled to one does not make it public.
    $this->actingAs($invitee)
        ->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee('Board decision');

    $this->actingAs($invitee)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Board decision');
});

it('does not put other people\'s discoverable polls on a personal dashboard', function () {
    discoverablePoll(['title' => 'Advertised poll']);

    $this->actingAs(verifiedUser())
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('Advertised poll');
});
