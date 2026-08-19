<?php

declare(strict_types=1);

use App\Actions\Polls\TransitionPoll;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Events\PollPublished;
use App\Events\PollResultsPublished;
use App\Events\PollVotingClosed;
use App\Events\PollVotingOpened;
use App\Exceptions\InsufficientPollOptions;
use App\Exceptions\InvalidPollTransition;
use App\Models\Ballot;
use App\Models\Poll;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

function transitionUrl(Poll $poll, PollTransition $transition): string
{
    return route('polls.transitions.store', ['poll' => $poll, 'transition' => $transition->value]);
}

it('publishes a draft', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)
        ->from(route('polls.show', $poll))
        ->post(transitionUrl($poll, PollTransition::Publish))
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionHas('status', __('polls.transitions.publish.done'));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::CollectingOptions)
        ->and($poll->published_at)->not->toBeNull();
});

it('reviews a draft in sentences before it can be published', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->approval(2)->create([
        'is_discoverable' => true,
        'allow_ballot_edits' => false,
        'anonymous_results' => true,
    ]);
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('polls.review.heading'))
        // Read back as consequences, not as field names.
        ->assertSee(__('polls.review.listed'))
        ->assertSee(trans_choice('polls.review.approval_limit', 2, ['count' => 2]))
        ->assertSee(__('polls.review.ballot_edits_refused'))
        ->assertSee(__('polls.review.results_anonymous'))
        ->assertDontSee(__('polls.review.ballot_edits_allowed'));
});

it('warns on the draft page when a poll cannot yet reach a vote', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    // The condition that would otherwise only surface as an error after clicking.
    $this->actingAs($owner)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertSee(trans_choice('polls.review.needs_options_owner', $poll->minimumOptions(), [
            'count' => $poll->minimumOptions(),
            'current' => 0,
        ]));

    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertDontSee(trans_choice('polls.review.needs_options_owner', $poll->minimumOptions(), [
            'count' => $poll->minimumOptions(),
            'current' => 2,
        ]));
});

it('drops the review summary once the poll is published', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    $this->actingAs($owner)
        ->get(route('polls.show', $poll))
        ->assertSuccessful()
        ->assertDontSee(__('polls.review.heading'));
});

it('refuses a transition that the current phase does not allow', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)
        ->from(route('polls.show', $poll))
        ->post(transitionUrl($poll, PollTransition::PublishResults))
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionHas('error');

    expect($poll->fresh()->status)->toBe(PollStatus::Draft);
});

it('refuses to open voting with fewer than two options', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Only one']);

    $this->actingAs($owner)
        ->from(route('polls.show', $poll))
        ->post(transitionUrl($poll, PollTransition::StartVoting))
        ->assertSessionHas('error', trans_choice('polls.errors.insufficient_options', 2, ['count' => 2]));

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);

    expect(fn () => app(TransitionPoll::class)->handle($poll->fresh(), PollTransition::StartVoting, $owner))
        ->toThrow(InsufficientPollOptions::class);
});

it('opens voting early once there are enough options', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['First', 'Second']);

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::StartVoting));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::Voting)
        ->and($poll->voting_open_at->lessThanOrEqualTo(CarbonImmutable::now()))->toBeTrue()
        ->and($poll->options_close_at->lessThanOrEqualTo($poll->voting_open_at))->toBeTrue();
});

it('closes voting early without rewriting a deadline that already passed', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $originalOpen = $poll->voting_open_at;

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::CloseVoting));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::Closed)
        ->and($poll->voting_open_at->equalTo($originalOpen))->toBeTrue()
        ->and($poll->voting_close_at->lessThanOrEqualTo(CarbonImmutable::now()))->toBeTrue();
});

it('publishes and withdraws results', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create();

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::PublishResults));

    expect($poll->fresh()->status)->toBe(PollStatus::ResultsPublished)
        ->and($poll->fresh()->results_published_at)->not->toBeNull();

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::UnpublishResults));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::Closed)
        ->and($poll->results_published_at)->toBeNull()
        // Automatic publication is switched off, otherwise reconciliation would
        // immediately publish the result again.
        ->and($poll->publish_results_automatically)->toBeFalse();
});

it('cancels a poll and keeps its ballots', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $participant = participantFor($poll, verifiedUser());
    Ballot::factory()->forParticipant($participant)->create();

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::Cancel));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::Cancelled)
        ->and($poll->cancelled_at)->not->toBeNull()
        ->and($poll->ballots()->count())->toBe(1);
});

it('is idempotent when the same transition is repeated', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::Publish));
    $publishedAt = $poll->fresh()->published_at;

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::Publish));

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::CollectingOptions)
        ->and($poll->published_at->equalTo($publishedAt))->toBeTrue()
        ->and($poll->activityLogs()->where('event', PollActivityEvent::PollPublished->value)->count())->toBe(1);
});

it('writes an audit entry for every transition', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['First', 'Second']);

    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::StartVoting));
    $this->actingAs($owner)->post(transitionUrl($poll, PollTransition::CloseVoting));

    $events = $poll->activityLogs()->pluck('event')->map(fn (PollActivityEvent $event): string => $event->value)->all();

    expect($events)->toContain(PollActivityEvent::VotingStarted->value)
        ->toContain(PollActivityEvent::VotingClosed->value);

    expect($poll->activityLogs()->latest('id')->first()->actor_user_id)->toBe($owner->getKey());
});

it('announces each transition as a domain event', function () {
    Event::fake([PollPublished::class, PollVotingOpened::class, PollVotingClosed::class, PollResultsPublished::class]);

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->manualResultPublication()->create();
    optionsFor($poll, ['First', 'Second']);

    $transitions = app(TransitionPoll::class);

    $poll = $transitions->handle($poll, PollTransition::Publish, $owner);
    Event::assertDispatched(PollPublished::class);

    $poll = $transitions->handle($poll, PollTransition::StartVoting, $owner);
    Event::assertDispatched(PollVotingOpened::class);

    $poll = $transitions->handle($poll, PollTransition::CloseVoting, $owner);
    Event::assertDispatched(PollVotingClosed::class);

    $transitions->handle($poll, PollTransition::PublishResults, $owner);
    Event::assertDispatched(PollResultsPublished::class);
});

it('does not announce a transition that changed nothing', function () {
    Event::fake([PollPublished::class]);

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    app(TransitionPoll::class)->handle($poll, PollTransition::Publish, $owner);

    Event::assertNotDispatched(PollPublished::class);
});

it('rejects a transition from a user who is not the owner', function () {
    $poll = Poll::factory()->draft()->create();

    $this->actingAs(verifiedUser())
        ->post(transitionUrl($poll, PollTransition::Publish))
        ->assertNotFound();

    expect($poll->fresh()->status)->toBe(PollStatus::Draft);
});

it('rejects an unknown transition name outright', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)
        ->post(route('polls.transitions.store', ['poll' => $poll, 'transition' => 'obliterate']))
        ->assertNotFound();
});

it('brings a stale poll up to date the moment it is accessed', function () {
    Notification::fake();

    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['First', 'Second']);

    // Move the schedule into the past without touching the stored status, as a
    // paused scheduler would leave it.
    $poll->forceFill([
        'options_close_at' => CarbonImmutable::now()->subHours(2),
        'voting_open_at' => CarbonImmutable::now()->subHour(),
    ])->save();

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);

    $this->actingAs($owner)->get(route('polls.show', $poll))->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);
});

it('cannot be transitioned out of the cancelled state', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->cancelled()->create();

    expect(fn () => app(TransitionPoll::class)->handle($poll, PollTransition::Publish, $owner))
        ->toThrow(InvalidPollTransition::class);
});

it('archives a finished poll but never one that is still running', function () {
    $owner = verifiedUser();

    $draft = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($draft, ['First', 'Second']);

    $this->actingAs($owner)
        ->delete(route('polls.archive', $draft))
        ->assertRedirect(route('dashboard'));

    // Gone from view, not gone. Asserted both ways round on purpose: the first
    // half alone would pass just as well if the row had been destroyed.
    expect(Poll::whereKey($draft->getKey())->exists())->toBeFalse()
        ->and(Poll::withTrashed()->whereKey($draft->getKey())->exists())->toBeTrue();

    $live = Poll::factory()->forOwner($owner)->voting()->create();

    $this->actingAs($owner)->delete(route('polls.archive', $live))->assertForbidden();

    expect(Poll::whereKey($live->getKey())->exists())->toBeTrue();
});
