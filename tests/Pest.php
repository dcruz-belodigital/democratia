<?php

declare(strict_types=1);

use App\DailyRewards\RewardSchedule;
use App\Enums\PollStatus;
use App\Models\DailyRewardClaim;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Environment guard
|--------------------------------------------------------------------------
|
| A cached configuration silently overrides everything phpunit.xml sets. The
| suite then runs as `local` rather than `testing`, which switches CSRF checking
| back on and — far worse — points the tests at the development database instead
| of the in-memory one. Both produce failures that look like application bugs, so
| the run stops here instead.
|
*/

pest()->beforeEach(function (): void {
    if (app()->configurationIsCached()) {
        throw new RuntimeException(
            'The configuration is cached, so this run would use the wrong environment '
            .'and the wrong database. Run `php artisan config:clear` first.'
        );
    }
})->in('Feature');

/*
|--------------------------------------------------------------------------
| Shared factories
|--------------------------------------------------------------------------
|
| Democratia gates poll creation and participation behind a confirmed email
| address, so almost every feature test needs a verified account.
|
*/

function verifiedUser(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function unverifiedUser(array $attributes = []): User
{
    return User::factory()->unverified()->create($attributes);
}

/**
 * A complete, valid poll form submission. Dates are supplied the way the
 * `datetime-local` inputs send them: local wall-clock time in the poll's zone.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function pollPayload(array $overrides = []): array
{
    $timezone = $overrides['timezone'] ?? 'Europe/Lisbon';
    $base = CarbonImmutable::now($timezone)->startOfHour();
    $local = fn (int $days): string => $base->addDays($days)->format('Y-m-d\TH:i');

    return array_merge([
        'title' => 'Where should the team retreat be?',
        'description' => 'Somewhere reachable by train.',
        'instructions' => null,
        'visibility' => 'public',
        'voting_method' => 'ranking',
        'option_mode' => 'owner_only',
        'approval_selection_limit' => null,
        'max_participants' => null,
        'timezone' => $timezone,
        'options_open_at' => $local(0),
        'options_close_at' => $local(2),
        'voting_open_at' => $local(3),
        'voting_close_at' => $local(5),
        'publish_results_automatically' => '1',
        'allow_ballot_edits' => '1',
        'allow_participant_option_edits' => '1',
        'show_option_submitter_names' => '1',
        'anonymous_results' => '1',
    ], $overrides);
}

/**
 * Adds the given subjects as options on a poll, in order.
 *
 * @param  array<int, string>  $subjects
 * @return array<string, PollOption> keyed by subject
 */
function optionsFor(Poll $poll, array $subjects): array
{
    $options = [];

    foreach (array_values($subjects) as $index => $subject) {
        $options[$subject] = PollOption::factory()
            ->forPoll($poll)
            ->withSubject($subject)
            ->atPosition($index + 1)
            ->create();
    }

    return $options;
}

function participantFor(Poll $poll, User $user): Participant
{
    return Participant::factory()->forPoll($poll)->forUser($user)->create();
}

/**
 * A participant of the shape written before taking part required an account.
 *
 * Nothing in the application can produce one any more, so this is how tests
 * assert that historical rows stay readable and keep counting towards results.
 */
function legacyGuestParticipantFor(Poll $poll, string $displayName = 'Visitor from the link'): Participant
{
    return Participant::factory()
        ->forPoll($poll)
        ->legacyGuest()
        ->create(['display_name' => $displayName]);
}

/**
 * A poll in the voting phase with the given options, ready to receive ballots.
 *
 * @param  array<int, string>  $subjects
 * @return array{0: Poll, 1: array<string, PollOption>}
 */
function votingPoll(User $owner, array $subjects, array $attributes = []): array
{
    $poll = Poll::factory()->forOwner($owner)->voting()->create($attributes);
    $options = optionsFor($poll, $subjects);

    expect($poll->fresh()->status)->toBe(PollStatus::Voting);

    return [$poll, $options];
}

/**
 * Casts a ballot as each given user in a poll that is open for voting.
 *
 * @param  array<int, User>  $voters
 * @param  array<string, PollOption>  $options
 */
function castBallots(Poll $poll, array $voters, array $options): void
{
    $subjects = array_keys($options);

    foreach ($voters as $voter) {
        test()->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options[$subjects[0]]->id => 1,
                $options[$subjects[1]]->id => 2,
            ],
        ])->assertSessionHasNoErrors();
    }
}

/**
 * Records a daily reward claim on a past date, the way a real streak accumulates.
 */
function claimOn(User $user, string $date, int $streakDay): DailyRewardClaim
{
    $schedule = app(RewardSchedule::class);
    $cycleDay = $schedule->cycleDay($streakDay);

    return DailyRewardClaim::create([
        'user_id' => $user->getKey(),
        'claim_date' => $date,
        'streak_day' => $streakDay,
        'cycle_day' => $cycleDay,
        'points' => $schedule->pointsForCycleDay($cycleDay),
        'claimed_at' => CarbonImmutable::parse($date)->addHours(9),
    ]);
}
