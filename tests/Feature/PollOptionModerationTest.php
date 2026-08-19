<?php

declare(strict_types=1);

use App\Enums\PointRule;
use App\Enums\PollActivityEvent;
use App\Enums\PollOptionStatus;
use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Enums\UserRole;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use App\Notifications\OptionReviewedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

/**
 * Approving what participants suggest.
 *
 * The feature is opt-in, so half of what matters here is that nothing changes when
 * it is off. The other half is that an option nobody approved never reaches a
 * ballot — which is one fact enforced in four places that have to agree: the ballot
 * screen, the ballot rules, the persistence action and the scorer.
 */
function moderatedPoll(User $owner, array $attributes = []): Poll
{
    return Poll::factory()
        ->forOwner($owner)
        ->openToParticipants()
        ->collectingOptions()
        ->create(array_merge(['require_option_approval' => true], $attributes));
}

/**
 * Suggests an option as the given user, through the participant-facing route.
 */
function suggestOption(Poll $poll, User $user, string $subject): PollOption
{
    test()->actingAs($user)
        ->post(route('poll.options.store', $poll), ['subject' => $subject, 'description' => null])
        ->assertSessionHasNoErrors();

    return $poll->options()->where('subject', $subject)->sole();
}

/*
|--------------------------------------------------------------------------
| Nothing changes when the setting is off
|--------------------------------------------------------------------------
*/

it('leaves a suggestion live immediately when the poll does not ask for approval', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->openToParticipants()->collectingOptions()->create();

    $option = suggestOption($poll, verifiedUser(), 'Pizza');

    expect($option->status)->toBe(PollOptionStatus::Approved)
        ->and($poll->approvedOptions()->count())->toBe(1);
});

it('gives the same answer about having enough options however the count was loaded', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $bare = Poll::whereKey($poll->getKey())->sole();
    $loaded = Poll::whereKey($poll->getKey())->withCount(['approvedOptions as approved_options_count'])->sole();

    // The trap this guards: a poll carrying the *unfiltered* count must not be able
    // to answer with it. A wrong `false` here would rewind a live poll and destroy
    // every ballot on it.
    $stale = Poll::whereKey($poll->getKey())->withCount('options')->sole();
    $stale->setAttribute('options_count', 99);

    expect($bare->hasEnoughOptionsToVote())->toBeTrue()
        ->and($loaded->hasEnoughOptionsToVote())->toBeTrue()
        ->and($stale->hasEnoughOptionsToVote())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Who sees what
|--------------------------------------------------------------------------
*/

it('holds a participant\'s suggestion back until the owner approves it', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);

    $option = suggestOption($poll, verifiedUser(), 'Pizza');

    expect($option->status)->toBe(PollOptionStatus::Pending)
        ->and($poll->approvedOptions()->count())->toBe(0);
});

it('approves the owner\'s own options without asking them', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);

    $this->actingAs($owner)
        ->post(route('polls.options.store', $poll), ['subject' => 'Frango', 'description' => null])
        ->assertSessionHasNoErrors();

    expect($poll->options()->sole()->status)->toBe(PollOptionStatus::Approved);
});

it('shows a pending suggestion to its submitter and the owner, and to nobody else', function () {
    $owner = verifiedUser();
    $submitter = verifiedUser();
    $stranger = verifiedUser();
    $admin = verifiedUser(['role' => UserRole::Admin]);
    $poll = moderatedPoll($owner);

    suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($submitter)->get(route('poll.show', $poll))->assertSee('Pizza');
    $this->actingAs($stranger)->get(route('poll.show', $poll))->assertDontSee('Pizza');
    $this->actingAs($owner)->get(route('polls.options.index', $poll))->assertSee('Pizza');
    $this->actingAs($admin)->get(route('polls.options.index', $poll))->assertSee('Pizza');
});

/**
 * The fragment *is* the page, refreshed. If the two ask different questions, a
 * refresh silently adds or removes rows.
 */
it('shows the same options through the refresh fragment as through the page', function () {
    $owner = verifiedUser();
    $submitter = verifiedUser();
    $stranger = verifiedUser();
    $poll = moderatedPoll($owner);
    suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($submitter)->get(route('poll.fragments.options', $poll))->assertSee('Pizza');
    $this->actingAs($stranger)->get(route('poll.fragments.options', $poll))->assertDontSee('Pizza');
});

/*
|--------------------------------------------------------------------------
| A pending option is not on the ballot
|--------------------------------------------------------------------------
*/

it('keeps voting shut while the only suggestions are waiting for the owner', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    suggestOption($poll, verifiedUser(), 'Pizza');
    suggestOption($poll, verifiedUser(), 'Frango');

    expect($poll->fresh()->hasEnoughOptionsToVote())->toBeFalse();

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);
});

it('tells the owner what is actually blocking voting, not a number they can disprove', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    optionsFor($poll, ['Porto', 'Lisboa', 'Braga']);
    $poll->options()->update(['status' => PollOptionStatus::Pending->value]);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    // Not "this poll needs 2 options" — the owner is looking at three.
    expect(session('error'))->toBe(trans_choice('polls.errors.insufficient_approved_options', 3, [
        'count' => 2,
        'pending' => 3,
    ]));
});

/**
 * The four places that must agree about what may be voted on. If the ballot screen
 * and the ballot rules ever disagree, a correctly filled form is rejected.
 */
it('offers exactly the options the ballot rules will accept', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();
    $poll = moderatedPoll($owner);
    $approved = optionsFor($poll, ['Porto', 'Lisboa']);
    suggestOption($poll, verifiedUser(), 'Pizza');

    $poll->update([
        'options_close_at' => CarbonImmutable::now()->subMinute(),
        'voting_open_at' => CarbonImmutable::now()->subMinute(),
    ]);

    $this->actingAs($owner)->get(route('polls.show', $poll));

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);

    $this->actingAs($voter)->get(route('poll.ballot.create', $poll))
        ->assertSuccessful()
        ->assertSee('Porto')
        ->assertDontSee('Pizza');

    // A complete ranking of the approved two, which is all the screen offered.
    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [
            $approved['Porto']->id => 1,
            $approved['Lisboa']->id => 2,
        ],
    ])->assertSessionHasNoErrors();

    expect($poll->ballots()->count())->toBe(1);
});

it('refuses a ballot that ranks a suggestion nobody approved', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();
    $poll = moderatedPoll($owner);
    $approved = optionsFor($poll, ['Porto', 'Lisboa']);
    $pending = suggestOption($poll, verifiedUser(), 'Pizza');

    $poll->update([
        'options_close_at' => CarbonImmutable::now()->subMinute(),
        'voting_open_at' => CarbonImmutable::now()->subMinute(),
    ]);
    $this->actingAs($owner)->get(route('polls.show', $poll));

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [
            $approved['Porto']->id => 1,
            $approved['Lisboa']->id => 2,
            $pending->id => 3,
        ],
    ])->assertSessionHasErrors();

    expect($poll->ballots()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| The window for deciding
|--------------------------------------------------------------------------
*/

it('still lets the owner approve after collection closed but before voting starts', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    optionsFor($poll, ['Porto', 'Lisboa']);
    $option = suggestOption($poll, verifiedUser(), 'Pizza');

    // Submissions are over; voting has not begun.
    $poll->update([
        'options_close_at' => CarbonImmutable::now()->subMinute(),
        'voting_open_at' => CarbonImmutable::now()->addHour(),
    ]);

    expect($poll->fresh()->acceptsOptionsAt())->toBeFalse();

    $this->actingAs($owner)
        ->post(route('polls.options.approve', ['poll' => $poll, 'option' => $option]))
        ->assertSessionHasNoErrors();

    expect($option->fresh()->status)->toBe(PollOptionStatus::Approved);
});

it('refuses to change any option once voting has started', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    optionsFor($poll, ['Porto', 'Lisboa']);
    $option = suggestOption($poll, verifiedUser(), 'Pizza');

    $poll->update([
        'options_close_at' => CarbonImmutable::now()->subMinute(),
        'voting_open_at' => CarbonImmutable::now()->subMinute(),
    ]);
    $this->actingAs($owner)->get(route('polls.show', $poll));

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);

    $this->actingAs($owner)
        ->post(route('polls.options.approve', ['poll' => $poll, 'option' => $option]))
        ->assertForbidden();

    expect($option->fresh()->status)->toBe(PollOptionStatus::Pending);
});

/*
|--------------------------------------------------------------------------
| The decision, and telling the person who made the suggestion
|--------------------------------------------------------------------------
*/

it('records who decided and tells the person who suggested it', function () {
    Notification::fake();

    $owner = verifiedUser();
    $submitter = verifiedUser();
    $poll = moderatedPoll($owner);
    $option = suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($owner)->post(route('polls.options.reject', ['poll' => $poll, 'option' => $option]), [
        'reason' => 'We had this last time.',
    ])->assertSessionHasNoErrors();

    $option->refresh();

    expect($option->status)->toBe(PollOptionStatus::Rejected)
        ->and($option->rejection_reason)->toBe('We had this last time.')
        ->and($option->reviewed_by_user_id)->toBe($owner->getKey())
        ->and($option->reviewed_at)->not->toBeNull()
        ->and($poll->activityLogs()->where('event', PollActivityEvent::OptionRejected->value)->exists())->toBeTrue();

    Notification::assertSentTo($submitter, OptionReviewedNotification::class, function ($notification) use ($submitter) {
        return $notification->toArray($submitter)['key'] === 'notifications.option_reviewed.rejected_with_reason';
    });
});

it('tells the submitter when their suggestion is approved, and nobody else', function () {
    Notification::fake();

    $owner = verifiedUser();
    $submitter = verifiedUser();
    $other = verifiedUser();
    $poll = moderatedPoll($owner);
    participantFor($poll, $other);
    $option = suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($owner)->post(route('polls.options.approve', ['poll' => $poll, 'option' => $option]));

    Notification::assertSentTo($submitter, OptionReviewedNotification::class);
    Notification::assertNotSentTo($other, OptionReviewedNotification::class);
    Notification::assertNotSentTo($owner, OptionReviewedNotification::class);
});

it('renders the decision as a sentence in the submitter\'s notification list', function () {
    $owner = verifiedUser();
    $submitter = verifiedUser();
    $poll = moderatedPoll($owner);
    $option = suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($owner)->post(route('polls.options.approve', ['poll' => $poll, 'option' => $option]));

    $this->actingAs($submitter)->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('notifications.option_reviewed.approved.title'))
        ->assertDontSee('notifications.option_reviewed');
});

/*
|--------------------------------------------------------------------------
| Changing the setting
|--------------------------------------------------------------------------
*/

it('releases what was waiting when the owner stops requiring approval', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    $pending = suggestOption($poll, verifiedUser(), 'Pizza');
    $refused = suggestOption($poll, verifiedUser(), 'Frango');

    $this->actingAs($owner)->post(route('polls.options.reject', ['poll' => $poll, 'option' => $refused]));

    $this->actingAs($owner)->put(route('polls.update', $poll), pollPayload([
        'title' => $poll->title,
        'option_mode' => 'open_to_participants',
        'require_option_approval' => '0',
        'confirmed' => '1',
    ]))->assertSessionHasNoErrors();

    // What was merely unread becomes live; what was refused stays refused.
    expect($pending->fresh()->status)->toBe(PollOptionStatus::Approved)
        ->and($refused->fresh()->status)->toBe(PollOptionStatus::Rejected);
});

it('does not retroactively hold back options submitted before approval was required', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->openToParticipants()->collectingOptions()->create();
    $option = suggestOption($poll, verifiedUser(), 'Pizza');

    $this->actingAs($owner)->put(route('polls.update', $poll), pollPayload([
        'title' => $poll->title,
        'option_mode' => 'open_to_participants',
        'require_option_approval' => '1',
        'confirmed' => '1',
    ]))->assertSessionHasNoErrors();

    // It was already visible to everybody. Un-publishing somebody else's
    // contribution after the fact is not what turning the setting on means.
    expect($option->fresh()->status)->toBe(PollOptionStatus::Approved);
});

it('drops the setting when the poll stops letting participants add options at all', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    $pending = suggestOption($poll, verifiedUser(), 'Pizza');

    $this->actingAs($owner)->put(route('polls.update', $poll), pollPayload([
        'title' => $poll->title,
        'option_mode' => 'owner_only',
        'require_option_approval' => '1',
        'confirmed' => '1',
    ]))->assertSessionHasNoErrors();

    expect($poll->fresh()->require_option_approval)->toBeFalse()
        ->and($pending->fresh()->status)->toBe(PollOptionStatus::Approved);
});

/*
|--------------------------------------------------------------------------
| Duplicates, the cap, and editing
|--------------------------------------------------------------------------
*/

it('treats a waiting suggestion as taken, and a refused one as free again', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    $first = suggestOption($poll, verifiedUser(), 'Pizza');

    // Waiting: the subject is spoken for.
    $this->actingAs(verifiedUser())
        ->post(route('poll.options.store', $poll), ['subject' => 'pizza', 'description' => null])
        ->assertSessionHasErrors('subject');

    $this->actingAs($owner)->post(route('polls.options.reject', ['poll' => $poll, 'option' => $first]));

    // Refused: somebody may propose it again. A refusal must not become a permanent
    // veto on a subject, nor leak the existence of a hidden row to a stranger.
    $this->actingAs(verifiedUser())
        ->post(route('poll.options.store', $poll), ['subject' => 'Pizza', 'description' => null])
        ->assertSessionHasNoErrors();

    expect($poll->options()->count())->toBe(2);
});

it('sends a rewritten suggestion back for review, but not a reworded description', function () {
    $owner = verifiedUser();
    $submitter = verifiedUser();
    $poll = moderatedPoll($owner);
    $option = suggestOption($poll, $submitter, 'Pizza');

    $this->actingAs($owner)->post(route('polls.options.approve', ['poll' => $poll, 'option' => $option]));

    $this->actingAs($submitter)->put(route('poll.options.update', ['poll' => $poll, 'option' => $option]), [
        'subject' => 'Pizza',
        'description' => 'From the place on the corner.',
    ])->assertSessionHasNoErrors();

    expect($option->fresh()->status)->toBe(PollOptionStatus::Approved);

    $this->actingAs($submitter)->put(route('poll.options.update', ['poll' => $poll, 'option' => $option]), [
        'subject' => 'Sushi',
        'description' => 'From the place on the corner.',
    ])->assertSessionHasNoErrors();

    // A different suggestion, so a different decision is owed.
    expect($option->fresh()->status)->toBe(PollOptionStatus::Pending);
});

it('keeps a refused suggestion on the record, out of the ballot and out of the count', function () {
    $owner = verifiedUser();
    $poll = moderatedPoll($owner);
    optionsFor($poll, ['Porto', 'Lisboa']);

    $refused = PollOption::factory()
        ->forPoll($poll)
        ->withSubject('Pizza')
        ->rejected('We had this last time.')
        ->create();

    $pending = PollOption::factory()
        ->forPoll($poll)
        ->withSubject('Sushi')
        ->pending()
        ->create();

    expect($poll->options()->count())->toBe(4)
        ->and($poll->approvedOptions()->count())->toBe(2)
        ->and($poll->pendingOptions()->count())->toBe(1)
        ->and($poll->fresh()->hasEnoughOptionsToVote())->toBeTrue();

    // Both stay on the owner's screen. Neither reaches anybody else's ballot.
    $this->actingAs($owner)->get(route('polls.options.index', $poll))
        ->assertSee('Pizza')
        ->assertSee('Sushi')
        ->assertSee('We had this last time.');

    expect($refused->fresh())->not->toBeNull()
        ->and($pending->fresh())->not->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Results and points
|--------------------------------------------------------------------------
*/

it('leaves a suggestion nobody approved out of the result and out of the payout', function () {
    $owner = verifiedUser();
    $suggester = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    $poll = moderatedPoll($owner);
    $approved = optionsFor($poll, ['Porto', 'Lisboa']);
    suggestOption($poll, $suggester, 'Pizza');

    $poll->update([
        'options_close_at' => CarbonImmutable::now()->subMinute(),
        'voting_open_at' => CarbonImmutable::now()->subMinute(),
    ]);
    $this->actingAs($owner)->get(route('polls.show', $poll));

    castBallots($poll->fresh(), $voters, $approved);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    $this->actingAs($owner)->get(route('polls.results.show', $poll))
        ->assertSuccessful()
        ->assertSee('Porto')
        ->assertDontSee('Pizza');

    // "Accepted" points are for an option that survived collection. This one did not.
    expect((int) PointTransaction::query()
        ->whereBelongsTo($suggester)
        ->where('rule', PointRule::PollOptionAccepted->value)
        ->sum('points'))->toBe(0);
});
