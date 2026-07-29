<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Models\Ballot;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Notifications\ResultsPublishedNotification;
use App\Notifications\VotingClosingSoonNotification;
use App\Notifications\VotingOpenedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;

/**
 * Puts a poll's schedule in the past without touching its stored status, which
 * is exactly the state a paused or failed scheduler leaves behind.
 */
function staleSchedule(Poll $poll, array $attributes): Poll
{
    $poll->forceFill($attributes)->save();

    return $poll->fresh();
}

it('opens voting for a poll whose voting window has arrived', function () {
    Notification::fake();

    $poll = Poll::factory()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    staleSchedule($poll, [
        'options_close_at' => CarbonImmutable::now()->subHours(2),
        'voting_open_at' => CarbonImmutable::now()->subHour(),
    ]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);
});

it('leaves a poll alone before its window arrives', function () {
    Notification::fake();

    $poll = Poll::factory()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::CollectingOptions);
});

it('never advances a draft', function () {
    Notification::fake();

    $poll = Poll::factory()->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    staleSchedule($poll, [
        'options_close_at' => CarbonImmutable::now()->subDays(2),
        'voting_open_at' => CarbonImmutable::now()->subDay(),
    ]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Draft);
});

it('closes voting when the deadline has passed', function () {
    Notification::fake();

    $poll = Poll::factory()->voting()->manualResultPublication()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->subMinute()]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Closed);
});

it('publishes results automatically when the poll asks for it', function () {
    Notification::fake();

    $poll = Poll::factory()->voting()->create(['publish_results_automatically' => true]);
    optionsFor($poll, ['Alpha', 'Beta']);

    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->subMinute()]);

    $this->artisan('polls:advance')->assertSuccessful();

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::ResultsPublished)
        ->and($poll->results_published_at)->not->toBeNull();
});

it('leaves a closed poll unpublished when publication is manual', function () {
    Notification::fake();

    $poll = Poll::factory()->closed()->create();

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Closed);
});

it('closes a poll that never gathered enough options to vote on', function () {
    Notification::fake();

    $poll = Poll::factory()->collectingOptions()->manualResultPublication()->create();
    optionsFor($poll, ['Only one']);

    staleSchedule($poll, [
        'options_close_at' => CarbonImmutable::now()->subDays(2),
        'voting_open_at' => CarbonImmutable::now()->subDay(),
        'voting_close_at' => CarbonImmutable::now()->subHour(),
    ]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::Closed);
});

it('catches a badly overdue poll up without announcing a window that already closed', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create([
        'publish_results_automatically' => true,
    ]);
    optionsFor($poll, ['Alpha', 'Beta']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    staleSchedule($poll, [
        'options_close_at' => CarbonImmutable::now()->subDays(4),
        'voting_open_at' => CarbonImmutable::now()->subDays(3),
        'voting_close_at' => CarbonImmutable::now()->subDay(),
    ]);

    $this->artisan('polls:advance')->assertSuccessful();

    expect($poll->fresh()->status)->toBe(PollStatus::ResultsPublished);

    $events = $poll->activityLogs()->pluck('event')->map(fn ($event): string => $event->value)->all();

    // The poll goes straight to closed: telling people voting is open when the
    // window shut a day ago would be a lie, so no such step is recorded and no
    // such notification is sent.
    expect($events)->toContain('voting_closed')
        ->toContain('results_published')
        ->not->toContain('voting_started');

    Notification::assertNotSentTo($invitee, VotingOpenedNotification::class);
    Notification::assertSentToTimes($invitee, ResultsPublishedNotification::class, 1);
});

it('is safe to run repeatedly', function () {
    Notification::fake();

    $poll = Poll::factory()->voting()->create(['publish_results_automatically' => true]);
    optionsFor($poll, ['Alpha', 'Beta']);
    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->subMinute()]);

    $this->artisan('polls:advance')->assertSuccessful();
    $publishedAt = $poll->fresh()->results_published_at;

    $this->artisan('polls:advance')->assertSuccessful();
    $this->artisan('polls:advance')->assertSuccessful();

    $poll->refresh();

    expect($poll->status)->toBe(PollStatus::ResultsPublished)
        ->and($poll->results_published_at->equalTo($publishedAt))->toBeTrue()
        ->and($poll->activityLogs()->where('event', 'results_published')->count())->toBe(1);
});

it('notifies invitees once when voting opens, however often it runs', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    staleSchedule($poll, [
        'options_close_at' => CarbonImmutable::now()->subHours(2),
        'voting_open_at' => CarbonImmutable::now()->subHour(),
    ]);

    $this->artisan('polls:advance');
    $this->artisan('polls:advance');
    $this->artisan('polls:advance');

    Notification::assertSentToTimes($invitee, VotingOpenedNotification::class, 1);

    expect($poll->fresh()->voting_opened_notified_at)->not->toBeNull();
});

it('notifies invitees once when results are published', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create([
        'publish_results_automatically' => true,
    ]);
    optionsFor($poll, ['Alpha', 'Beta']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->subMinute()]);

    $this->artisan('polls:advance');
    $this->artisan('polls:advance');

    Notification::assertSentToTimes($invitee, ResultsPublishedNotification::class, 1);
});

it('reminds people who have not voted that voting closes soon', function () {
    Notification::fake();

    $owner = verifiedUser();
    $silent = verifiedUser();
    $voted = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    foreach ([$silent, $voted] as $user) {
        PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $user->getKey()]);
    }

    Ballot::factory()->forParticipant(participantFor($poll, $voted))->create();

    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->addHours(3)]);

    $this->artisan('polls:advance')->assertSuccessful();
    $this->artisan('polls:advance')->assertSuccessful();

    Notification::assertSentToTimes($silent, VotingClosingSoonNotification::class, 1);
    Notification::assertNotSentTo($voted, VotingClosingSoonNotification::class);
});

it('does not remind about a deadline that is still far away', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    optionsFor($poll, ['Alpha', 'Beta']);
    PollInvitation::factory()->create(['poll_id' => $poll->getKey(), 'user_id' => $invitee->getKey()]);

    staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->addDays(5)]);

    $this->artisan('polls:advance')->assertSuccessful();

    Notification::assertNotSentTo($invitee, VotingClosingSoonNotification::class);
});

it('processes polls in chunks', function () {
    Notification::fake();

    foreach (range(1, 7) as $ignored) {
        $poll = Poll::factory()->voting()->create(['publish_results_automatically' => true]);
        optionsFor($poll, ['Alpha '.$ignored, 'Beta '.$ignored]);
        staleSchedule($poll, ['voting_close_at' => CarbonImmutable::now()->subMinute()]);
    }

    $this->artisan('polls:advance', ['--chunk' => 2])->assertSuccessful();

    expect(Poll::where('status', PollStatus::ResultsPublished->value)->count())->toBe(7);
});

it('is registered on the schedule with overlap protection', function () {
    $events = collect(app(Schedule::class)->events());

    $event = $events->first(fn ($event): bool => str_contains($event->command ?? '', 'polls:advance'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});
