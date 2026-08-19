<?php

declare(strict_types=1);

use App\Enums\PointRule;
use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Enums\PollUpdateNotice;
use App\Models\Ballot;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use App\Notifications\PollUpdatedNotification;
use App\Notifications\VotingOpenedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The schedule of a poll that is already running.
 *
 * A poll's phase is derived from its four scheduled moments, so editing them is
 * not bookkeeping: it is how an owner reopens a stage that has closed, and the
 * one thing in the application that can destroy a vote somebody has cast.
 */

/**
 * A schedule form submission in the poll's own time zone, the way the
 * `datetime-local` inputs send it.
 *
 * @param  array<string, string>  $moments  offsets from now, as Carbon modifiers
 * @return array<string, mixed>
 */
function schedulePayload(Poll $poll, array $moments, array $overrides = []): array
{
    $now = CarbonImmutable::now($poll->timezone);

    $local = fn (string $modifier): string => $now->modify($modifier)->format('Y-m-d\TH:i');

    return pollPayload(array_merge([
        'title' => $poll->title,
        'description' => $poll->description,
        'visibility' => $poll->visibility->value,
        'voting_method' => $poll->voting_method->value,
        'option_mode' => $poll->option_mode->value,
        'timezone' => $poll->timezone,
        'options_open_at' => $local($moments['options_open_at']),
        'options_close_at' => $local($moments['options_close_at']),
        'voting_open_at' => $local($moments['voting_open_at']),
        'voting_close_at' => $local($moments['voting_close_at']),
    ], $overrides));
}

/**
 * The same submission with the poll's stored schedule read back out, so nothing
 * about the timetable moves and only the overrides are a change.
 *
 * @return array<string, mixed>
 */
function unchangedSchedulePayload(Poll $poll, array $overrides = []): array
{
    $moments = collect(['options_open_at', 'options_close_at', 'voting_open_at', 'voting_close_at'])
        ->mapWithKeys(fn (string $field): array => [
            $field => CarbonImmutable::instance($poll->{$field})
                ->setTimezone($poll->timezone)
                ->format('Y-m-d\\TH:i'),
        ])
        ->all();

    return pollPayload(array_merge([
        'title' => $poll->title,
        'description' => $poll->description,
        'visibility' => $poll->visibility->value,
        'voting_method' => $poll->voting_method->value,
        'option_mode' => $poll->option_mode->value,
        'timezone' => $poll->timezone,
        'publish_results_automatically' => $poll->publish_results_automatically ? '1' : '0',
    ], $moments, $overrides));
}

/*
|--------------------------------------------------------------------------
| Moving the schedule moves the poll
|--------------------------------------------------------------------------
*/

it('reopens option collection when the owner pushes the closing time into the future', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    expect($poll->status)->toBe(PollStatus::Voting);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-3 days',
            'options_close_at' => '+1 hour',
            'voting_open_at' => '+2 hours',
            'voting_close_at' => '+2 days',
        ], ['confirmed' => '1']))
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);
});

it('opens voting when the owner brings the opening time forward', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-2 days',
            'options_close_at' => '-1 minute',
            'voting_open_at' => '-1 minute',
            'voting_close_at' => '+2 days',
        ], ['confirmed' => '1']))
        ->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);
});

it('reopens voting on a closed poll without touching the votes already cast', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->closed()->create();
    $options = optionsFor($poll, ['Porto', 'Lisboa']);
    Ballot::factory()->forParticipant(participantFor($poll, $voter))->create([
        'poll_id' => $poll->getKey(),
    ]);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-5 days',
            'options_close_at' => '-3 days',
            'voting_open_at' => '-3 days',
            'voting_close_at' => '+2 days',
        ], ['confirmed' => '1', 'publish_results_automatically' => '0']))
        ->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::Voting)
        ->and($poll->ballots()->count())->toBe(1);
});

it('withdraws published results when voting is extended past them', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-5 days',
            'options_close_at' => '-3 days',
            'voting_open_at' => '-3 days',
            'voting_close_at' => '+2 days',
        ], ['confirmed' => '1']))
        ->assertSessionHasNoErrors();

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::Voting)
        ->and($poll->results_published_at)->toBeNull();
});

it('leaves a draft where it is, whatever its dates say', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-2 days',
            'options_close_at' => '-1 day',
            'voting_open_at' => '-1 day',
            'voting_close_at' => '+2 days',
        ]))
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::Draft);
});

/*
|--------------------------------------------------------------------------
| Confirmation
|--------------------------------------------------------------------------
*/

it('refuses to save a change that moves the poll until the owner confirms it', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-3 days',
            'options_close_at' => '+1 hour',
            'voting_open_at' => '+2 hours',
            'voting_close_at' => '+2 days',
        ]))
        ->assertRedirect(route('polls.edit', $poll))
        ->assertSessionHas('pollUpdateImpact');

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);
});

it('spells out the current stage, the new stage and the votes at stake', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);
    Ballot::factory()->forParticipant(participantFor($poll, $voter))->create([
        'poll_id' => $poll->getKey(),
    ]);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-3 days',
            'options_close_at' => '+1 hour',
            'voting_open_at' => '+2 hours',
            'voting_close_at' => '+2 days',
        ]));

    $sentences = session('pollUpdateImpact')['sentences'];

    expect(session('pollUpdateImpact')['destructive'])->toBeTrue()
        ->and($sentences)->toContain(__('polls.impact.phase_change', [
            'from' => PollStatus::Voting->label(),
            'to' => PollStatus::CollectingOptions->label(),
        ]))
        ->and($sentences)->toContain(__('polls.impact.options_reopened'))
        ->and($sentences)->toContain(trans_choice('polls.impact.ballots_discarded', 1, ['count' => 1]))
        ->and($sentences)->toContain(__('polls.impact.participants_notified'));
});

it('shows the confirmation on the edit page with the submitted dates still in the form', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $payload = schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ]);

    $this->actingAs($owner)->put(route('polls.update', $poll), $payload);

    $this->actingAs($owner)->get(route('polls.edit', $poll))
        ->assertSuccessful()
        ->assertSee(__('polls.impact.heading'))
        ->assertSee(__('polls.impact.confirm'))
        ->assertSee($payload['options_close_at'], escape: false);
});

it('saves a change that leaves the timetable alone without asking twice', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), unchangedSchedulePayload($poll, [
            'title' => 'A clearer question',
        ]))
        ->assertRedirect(route('polls.show', $poll))
        ->assertSessionMissing('pollUpdateImpact');

    expect($poll->fresh()->title)->toBe('A clearer question')
        ->and($poll->fresh()->status)->toBe(PollStatus::Voting);
});

/*
|--------------------------------------------------------------------------
| Votes
|--------------------------------------------------------------------------
*/

it('deletes the votes, and their preferences, when option collection reopens', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, $voters, $options);

    expect($poll->ballots()->count())->toBe(2);

    $this->actingAs($owner)
        ->put(route('polls.update', $poll), schedulePayload($poll, [
            'options_open_at' => '-3 days',
            'options_close_at' => '+1 hour',
            'voting_open_at' => '+2 hours',
            'voting_close_at' => '+2 days',
        ], ['confirmed' => '1']))
        ->assertSessionHasNoErrors();

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions)
        ->and($poll->ballots()->count())->toBe(0)
        ->and(DB::table('ballot_preferences')->count())->toBe(0);
});

it('records the rewind in the poll\'s activity, with what it cost', function () {
    $owner = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, [verifiedUser()], $options);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    $entry = $poll->activityLogs()->where('event', PollActivityEvent::PhaseRewound->value)->sole();

    expect($entry->metadata['from'])->toBe(PollStatus::Voting->value)
        ->and($entry->metadata['to'])->toBe(PollStatus::CollectingOptions->value)
        ->and($entry->metadata['discarded_ballots'])->toBe(1);
});

it('lets the owner manage options again once collection has reopened', function () {
    $owner = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    $this->actingAs($owner)
        ->delete(route('polls.options.destroy', ['poll' => $poll, 'option' => $options['Porto']]))
        ->assertSessionHasNoErrors();

    expect($poll->options()->count())->toBe(1);
});

it('takes back the points those votes earned, and leaves the poll published', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, $voters, $options);

    // Points are only ever paid once voting has closed, so the poll has to get
    // there before there is anything to take back.
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    $balance = fn (User $user, PointRule $rule): int => (int) PointTransaction::query()
        ->whereBelongsTo($user)
        ->where('rule', $rule->value)
        ->sum('points');

    expect($balance($voters[0], PointRule::BallotCompleted))->toBe(3)
        ->and($balance($owner, PointRule::PollCompleted))->toBe(10);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions)
        ->and($balance($voters[0], PointRule::BallotCompleted))->toBe(0)
        ->and($balance($owner, PointRule::PollCompleted))->toBe(0)
        // Reversed, not deleted: a balance that goes down stays explainable.
        ->and(PointTransaction::whereNotNull('reversal_of_id')->count())->toBeGreaterThan(0);
});

/*
|--------------------------------------------------------------------------
| Telling the participants
|--------------------------------------------------------------------------
*/

it('tells everyone taking part that their votes were cleared', function () {
    Notification::fake();

    $owner = verifiedUser();
    $voter = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, [$voter], $options);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    Notification::assertSentTo($voter, PollUpdatedNotification::class, function ($notification) use ($voter) {
        $payload = $notification->toArray($voter);

        return $payload['key'] === 'notifications.poll_updated.'.PollUpdateNotice::VotesCleared->value;
    });
});

it('renders the change as a sentence in the reader\'s notification list', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Porto', 'Lisboa']);
    castBallots($poll, [$voter], $options);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    $this->actingAs($voter)->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('notifications.poll_updated.votes_cleared.title'))
        ->assertDontSee('notifications.poll_updated');
});

it('does not notify the owner about their own change', function () {
    Notification::fake();

    $owner = verifiedUser();
    $other = verifiedUser();
    [$poll] = votingPoll($owner, ['Porto', 'Lisboa']);
    participantFor($poll, $owner);
    participantFor($poll, $other);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '+1 hour',
        'voting_open_at' => '+2 hours',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    // The other participant proves the announcement went out at all, so the
    // owner's silence is a decision rather than an absence.
    Notification::assertSentTo($other, PollUpdatedNotification::class);
    Notification::assertNotSentTo($owner, PollUpdatedNotification::class);
});

it('announces voting opening through the transition that opened it, not as an edit', function () {
    Notification::fake();

    $owner = verifiedUser();
    $voter = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);
    participantFor($poll, $voter);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-2 days',
        'options_close_at' => '-1 minute',
        'voting_open_at' => '-1 minute',
        'voting_close_at' => '+2 days',
    ], ['confirmed' => '1']));

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);

    Notification::assertSentTo($voter, VotingOpenedNotification::class);
    Notification::assertSentTo($voter, PollUpdatedNotification::class, function ($notification) use ($voter) {
        $payload = $notification->toArray($voter);

        // Not "voting reopened": the poll moved forward, and the phase has its own
        // announcement. This one only reports that the dates changed.
        return $payload['key'] === 'notifications.poll_updated.'.PollUpdateNotice::ScheduleChanged->value;
    });
});

it('tells invited people about a change even before they have taken part', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    optionsFor($poll, ['Porto', 'Lisboa']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-3 days',
        'options_close_at' => '-1 hour',
        'voting_open_at' => '-1 hour',
        'voting_close_at' => '+5 days',
    ], ['confirmed' => '1', 'visibility' => 'private']));

    Notification::assertSentTo($invitee, PollUpdatedNotification::class, function ($notification) use ($invitee) {
        $payload = $notification->toArray($invitee);

        return $payload['key'] === 'notifications.poll_updated.'.PollUpdateNotice::ScheduleChanged->value;
    });
});

it('says nothing to anybody about a draft', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->draft()->create();
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    $this->actingAs($owner)->put(route('polls.update', $poll), schedulePayload($poll, [
        'options_open_at' => '-1 day',
        'options_close_at' => '+1 day',
        'voting_open_at' => '+2 days',
        'voting_close_at' => '+5 days',
    ], ['visibility' => 'private']));

    Notification::assertNotSentTo($invitee, PollUpdatedNotification::class);
});
