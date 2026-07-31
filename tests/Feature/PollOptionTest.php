<?php

declare(strict_types=1);

use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;

function optionPayload(array $overrides = []): array
{
    return array_merge([
        'subject' => 'Serra da Estrela',
        'description' => 'Three hours by coach, plenty of walking.',
    ], $overrides);
}

it('lets the owner add options to a draft', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)
        ->from(route('polls.options.index', $poll))
        ->post(route('polls.options.store', $poll), optionPayload())
        ->assertSessionHas('status', __('options.add.added'));

    $option = $poll->options()->sole();

    expect($option->subject)->toBe('Serra da Estrela')
        ->and($option->position)->toBe(1)
        ->and($option->submitted_by_user_id)->toBe($owner->getKey());
});

it('lets the owner add options while collection is open', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload())
        ->assertSessionHasNoErrors();

    expect($poll->options()->count())->toBe(1);
});

it('stops the owner adding options once voting has started', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload())
        ->assertForbidden();

    expect($poll->options()->count())->toBe(0);
});

it('lets a participant submit an option when the poll is open to participants', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $participant = verifiedUser();

    $this->actingAs($participant)
        ->post(route('poll.options.store', $poll), optionPayload())
        ->assertRedirect(route('poll.show', $poll));

    $option = $poll->options()->sole();

    expect($option->submitted_by_user_id)->toBe($participant->getKey())
        ->and($option->participant_id)->not->toBeNull()
        ->and($poll->participants()->count())->toBe(1);
});

it('refuses an option from a visitor with no account', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();

    $this->post(route('poll.options.store', $poll), optionPayload())
        ->assertRedirect(route('login'));

    expect($poll->options()->count())->toBe(0)
        ->and($poll->participants()->count())->toBe(0);
});

it('joins the poll on the first option a participant contributes', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $this->actingAs($user)
        ->post(route('poll.options.store', $poll), optionPayload())
        ->assertRedirect(route('poll.show', $poll));

    $option = $poll->options()->sole();

    expect($poll->participants()->count())->toBe(1)
        ->and($option->submitted_by_user_id)->toBe($user->getKey())
        ->and($option->submitterName())->toBe('Ana Ferreira');
});

it('takes the submitter from the account and ignores any name in the request', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $this->actingAs($user)
        ->post(route('poll.options.store', $poll), optionPayload([
            'submitted_by_name' => 'Somebody Else',
            'submitted_by_user_id' => verifiedUser()->getKey(),
        ]))
        ->assertSessionHasNoErrors();

    $option = $poll->options()->sole();

    expect($option->submitted_by_user_id)->toBe($user->getKey())
        ->and($option->submitted_by_name)->toBeNull()
        ->and($option->submitterName())->toBe('Ana Ferreira');
});

it('follows a renamed profile when crediting an option', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $this->actingAs($user)->post(route('poll.options.store', $poll), optionPayload());

    $user->update(['name' => 'Ana Ferreira-Silva']);

    expect($poll->options()->sole()->submitterName())->toBe('Ana Ferreira-Silva');
});

it('still credits an option submitted before attribution came from an account', function () {
    $poll = Poll::factory()->collectingOptions()->create();

    $option = PollOption::factory()
        ->forPoll($poll)
        ->withLegacyAttribution('Visitor from the link')
        ->create();

    expect($option->submitted_by_user_id)->toBeNull()
        ->and($option->submitterName())->toBe('Visitor from the link');
});

it('rejects a participant option when only the owner may add options', function () {
    $poll = Poll::factory()->collectingOptions()->create();

    $this->actingAs(verifiedUser())
        ->post(route('poll.options.store', $poll), optionPayload())
        ->assertForbidden();

    expect($poll->options()->count())->toBe(0);
});

it('rejects a participant option once collection has closed', function () {
    $poll = Poll::factory()->voting()->openToParticipants()->create();

    $this->actingAs(verifiedUser())
        ->post(route('poll.options.store', $poll), optionPayload())
        ->assertForbidden();
});

it('requires a subject', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload(['subject' => '']))
        ->assertSessionHasErrors('subject');

    expect($poll->options()->count())->toBe(0);
});

it('accepts an option with no description', function (mixed $description) {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload(['description' => $description]))
        ->assertSessionHasNoErrors();

    // Blank of any shape becomes null, so "no description" has one form.
    expect($poll->options()->sole()->description)->toBeNull();
})->with([[''], ['   '], [null]]);

it('keeps a description that was given', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload(['description' => '  Reachable by train.  ']))
        ->assertSessionHasNoErrors();

    expect($poll->options()->sole()->description)->toBe('Reachable by train.');
});

it('rejects input that is empty once trimmed', function (string $value) {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload(['subject' => $value]))
        ->assertSessionHasErrors('subject');
})->with([['   '], ['---'], ['...!?']]);

it('squishes whitespace in the stored subject', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)->post(route('polls.options.store', $poll), optionPayload([
        'subject' => "  Serra   da    Estrela \n",
    ]));

    expect($poll->options()->sole()->subject)->toBe('Serra da Estrela');
});

it('rejects a near-duplicate subject in the same poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Serra da Estrela']);

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), optionPayload(['subject' => '  serra  DA estrela ']))
        ->assertSessionHasErrors(['subject' => __('options.errors.duplicate_subject')]);

    expect($poll->options()->count())->toBe(1);
});

it('allows the same subject in a different poll', function () {
    $owner = verifiedUser();
    $first = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    $second = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    optionsFor($first, ['Serra da Estrela']);

    $this->actingAs($owner)
        ->post(route('polls.options.store', $second), optionPayload(['subject' => 'Serra da Estrela']))
        ->assertSessionHasNoErrors();

    expect($second->options()->count())->toBe(1);
});

it('lets a participant edit their own option when the poll allows it', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser();
    $participant = participantFor($poll, $user);
    $option = PollOption::factory()->submittedByParticipant($participant)->create();

    $this->actingAs($user)
        ->put(route('poll.options.update', ['poll' => $poll, 'option' => $option]), optionPayload([
            'subject' => 'Gerês',
        ]))
        ->assertRedirect(route('poll.show', $poll));

    expect($option->fresh()->subject)->toBe('Gerês');
});

it('stops a participant editing somebody else\'s option', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();

    $mine = participantFor($poll, verifiedUser());
    $theirs = participantFor($poll, $intruder = verifiedUser());
    $option = PollOption::factory()->submittedByParticipant($mine)->create();

    $this->actingAs($intruder)
        ->put(route('poll.options.update', ['poll' => $poll, 'option' => $option]), optionPayload())
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('poll.options.destroy', ['poll' => $poll, 'option' => $option]))
        ->assertForbidden();

    expect($option->fresh()->subject)->toBe($option->subject);
    expect($theirs->submittedOptions()->count())->toBe(0);
});

it('stops a participant editing their option when the poll forbids it', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create([
        'allow_participant_option_edits' => false,
    ]);
    $user = verifiedUser();
    $participant = participantFor($poll, $user);
    $option = PollOption::factory()->submittedByParticipant($participant)->create();

    $this->actingAs($user)
        ->put(route('poll.options.update', ['poll' => $poll, 'option' => $option]), optionPayload())
        ->assertForbidden();
});

it('lets a participant withdraw their own option', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser();
    $participant = participantFor($poll, $user);
    $option = PollOption::factory()->submittedByParticipant($participant)->create();

    $this->actingAs($user)
        ->delete(route('poll.options.destroy', ['poll' => $poll, 'option' => $option]))
        ->assertRedirect(route('poll.show', $poll));

    expect($poll->options()->count())->toBe(0);
});

it('makes options immutable once voting starts', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $options = optionsFor($poll, ['First', 'Second']);
    $option = $options['First'];

    $this->actingAs($owner)
        ->put(route('polls.options.update', ['poll' => $poll, 'option' => $option]), optionPayload())
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('polls.options.destroy', ['poll' => $poll, 'option' => $option]))
        ->assertForbidden();

    expect($poll->options()->count())->toBe(2)
        ->and($option->fresh()->subject)->toBe('First');
});

it('lets the owner reorder options for display', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    $options = optionsFor($poll, ['First', 'Second', 'Third']);

    $this->actingAs($owner)
        ->from(route('polls.options.index', $poll))
        ->post(route('polls.options.reorder', $poll), [
            'positions' => [
                $options['Third']->id => 1,
                $options['First']->id => 2,
                $options['Second']->id => 3,
            ],
        ])
        ->assertSessionHas('status', __('options.reorder.saved'));

    expect($poll->options()->pluck('subject')->all())->toBe(['Third', 'First', 'Second']);
});

it('enforces the maximum number of options', function () {
    config(['democratia.polls.maximum_options' => 2]);

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['First', 'Second']);

    $this->actingAs($owner)
        ->from(route('polls.options.index', $poll))
        ->post(route('polls.options.store', $poll), optionPayload())
        ->assertSessionHas('error', __('options.errors.too_many', ['count' => 2]));

    expect($poll->options()->count())->toBe(2);
});

it('escapes user supplied option content', function () {
    $poll = Poll::factory()->collectingOptions()->create();
    PollOption::factory()->forPoll($poll)->create([
        'subject' => '<script>alert(1)</script>',
        'normalized_subject' => PollOption::normalizeSubject('<script>alert(1)</script>'),
        'description' => '<img src=x onerror=alert(2)>',
    ]);

    $response = $this->get(route('poll.show', $poll));

    $response->assertSuccessful()
        ->assertDontSee('<script>alert(1)</script>', escape: false)
        ->assertDontSee('<img src=x onerror=alert(2)>', escape: false)
        ->assertSee('&lt;script&gt;', escape: false);
});

it('reuses one participant record per account across submissions', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser();

    $this->actingAs($user)
        ->post(route('poll.options.store', $poll), optionPayload(['subject' => 'First idea']))
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('poll.options.store', $poll), optionPayload(['subject' => 'Second idea']))
        ->assertSessionHasNoErrors();

    expect($poll->participants()->count())->toBe(1)
        ->and($poll->options()->count())->toBe(2);
});

it('keeps a legacy guest token out of every serialised participant', function () {
    $poll = Poll::factory()->collectingOptions()->create();
    $participant = legacyGuestParticipantFor($poll);

    expect($participant->guest_token_hash)->toMatch('/^[0-9a-f]{64}$/')
        ->and($participant->toArray())->not->toHaveKey('guest_token_hash')
        ->and($participant->isLegacyGuest())->toBeTrue();
});

it('normalises subjects for duplicate detection', function () {
    expect(PollOption::normalizeSubject('  Serra   da  Estrela '))->toBe('serra da estrela')
        ->and(PollOption::normalizeSubject('SERRA DA ESTRELA'))->toBe('serra da estrela')
        ->and(PollOption::normalizeSubject('Gerês'))->toBe('geres');
});

it('gives one account a separate participant record in every poll', function () {
    $first = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $second = Poll::factory()->collectingOptions()->openToParticipants()->create();
    $user = verifiedUser();

    $this->actingAs($user)->post(route('poll.options.store', $first), optionPayload());
    $this->actingAs($user)->post(route('poll.options.store', $second), optionPayload());

    // One account, one participant per poll: the same person is recognised in
    // both, but the records — and therefore the ballots — stay separate.
    expect(Participant::count())->toBe(2)
        ->and($first->participants()->sole()->user_id)
        ->toBe($second->participants()->sole()->user_id);
});

it('refuses to admit a participant beyond the configured limit', function () {
    $poll = Poll::factory()->collectingOptions()->openToParticipants()->create(['max_participants' => 1]);
    participantFor($poll, verifiedUser());

    $this->actingAs(verifiedUser())
        ->from(route('poll.show', $poll))
        ->post(route('poll.options.store', $poll), optionPayload())
        ->assertSessionHas('error', __('polls.errors.at_capacity'));

    expect($poll->participants()->count())->toBe(1);
});
