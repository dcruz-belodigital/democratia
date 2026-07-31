<?php

declare(strict_types=1);

use App\Models\Poll;
use App\Models\PollInvitation;

it('serves a public poll to anyone holding the link', function () {
    $poll = Poll::factory()->collectingOptions()->create(['title' => 'Retreat location']);

    $this->get(route('poll.show', $poll))
        ->assertSuccessful()
        ->assertSee('Retreat location');
});

it('does not list other people\'s public polls anywhere', function () {
    $stranger = verifiedUser();
    Poll::factory()->collectingOptions()->create(['title' => 'Someone else\'s poll']);

    $this->actingAs($stranger)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee('Someone else\'s poll');

    // Nor in the public directory: this poll was never marked discoverable.
    $this->actingAs($stranger)->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee('Someone else\'s poll');
});

it('rejects a guessed public identifier', function () {
    Poll::factory()->collectingOptions()->create();

    $this->get(url('/polls/'.str_repeat('a', 32)))->assertNotFound();
});

it('shows a private poll to an invited user', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create([
        'title' => 'Board decision',
    ]);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($invitee)->get(route('poll.show', $poll))
        ->assertSuccessful()
        ->assertSee('Board decision');
});

it('hides a private poll from a user who was not invited, without revealing it exists', function () {
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create(['title' => 'Board decision']);

    $response = $this->actingAs(verifiedUser())->get(route('poll.show', $poll));

    $response->assertNotFound()->assertDontSee('Board decision');
});

it('hides a private poll from a guest', function () {
    $poll = Poll::factory()->privateVisibility()->collectingOptions()->create();

    $this->get(route('poll.show', $poll))->assertNotFound();
});

it('hides a private poll once an invitation is revoked', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();
    $invitation = PollInvitation::factory()->create([
        'poll_id' => $poll->getKey(),
        'user_id' => $invitee->getKey(),
    ]);

    $this->actingAs($invitee)->get(route('poll.show', $poll))->assertSuccessful();

    $this->actingAs($owner)
        ->delete(route('polls.invitations.destroy', ['poll' => $poll, 'invitation' => $invitation]));

    $this->actingAs($invitee)->get(route('poll.show', $poll))->assertNotFound();
});

it('hides a draft from everybody but its owner', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)->get(route('poll.show', $poll))->assertSuccessful();
    $this->actingAs(verifiedUser())->get(route('poll.show', $poll))->assertNotFound();
    $this->get(route('poll.show', $poll))->assertNotFound();
});

it('lets an owner manage their own poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)->get(route('polls.show', $poll))->assertSuccessful();
    $this->actingAs($owner)->get(route('polls.edit', $poll))->assertSuccessful();
});

it('stops another user managing a poll', function () {
    $poll = Poll::factory()->collectingOptions()->create();
    $stranger = verifiedUser();

    $this->actingAs($stranger)->get(route('polls.show', $poll))->assertNotFound();
    $this->actingAs($stranger)->get(route('polls.edit', $poll))->assertNotFound();
    $this->actingAs($stranger)->put(route('polls.update', $poll), pollPayload())->assertNotFound();
    $this->actingAs($stranger)->delete(route('polls.destroy', $poll))->assertNotFound();
    $this->actingAs($stranger)->get(route('polls.options.index', $poll))->assertNotFound();
    $this->actingAs($stranger)->get(route('polls.invitations.index', $poll))->assertNotFound();
});

it('regenerates the participant link only for the owner and invalidates the old one', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    $original = $poll->public_id;

    $this->actingAs(verifiedUser())
        ->post(route('polls.public-id.update', $poll))
        ->assertNotFound();

    $this->actingAs($owner)
        ->from(route('polls.show', $poll))
        ->post(route('polls.public-id.update', $poll))
        ->assertRedirect(route('polls.show', $poll));

    $poll->refresh();

    expect($poll->public_id)->not->toBe($original);

    $this->get(url('/polls/'.$original))->assertNotFound();
    $this->get(route('poll.show', $poll))->assertSuccessful();
});

it('never puts an owner secret in the query string', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    foreach ([route('polls.show', $poll), route('polls.edit', $poll), route('polls.options.index', $poll)] as $url) {
        expect($url)->not->toContain('?')
            ->not->toContain($poll->public_id);
    }
});
