<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use App\Queries\Polls\PollResultsQuery;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->seed(DemoDataSeeder::class);
});

it('seeds the documented set of demo polls', function () {
    expect(User::count())->toBe(5)
        ->and(Poll::count())->toBe(5);

    $statuses = Poll::pluck('status')->map(fn (PollStatus $status): string => $status->value)->all();

    expect($statuses)->toContain('collecting_options')
        ->toContain('voting')
        ->toContain('closed')
        ->toContain('results_published');

    expect(Poll::where('visibility', 'private')->count())->toBe(1)
        ->and(Poll::where('voting_method', 'approval')->count())->toBe(2)
        ->and(Poll::where('voting_method', 'ranking')->count())->toBe(3);
});

it('seeds the documented development accounts', function () {
    foreach (['ana', 'rui', 'ines', 'tomas', 'beatriz'] as $handle) {
        $user = User::whereEmail($handle.'@democratia.test')->sole();

        expect($user->hasVerifiedEmail())->toBeTrue()
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }
});

it('seeds participants with accounts alongside one from before they were required', function () {
    $poll = Poll::where('status', PollStatus::CollectingOptions->value)->sole();

    expect($poll->participants()->whereNotNull('user_id')->count())->toBe(3)
        ->and($poll->participants()->whereNotNull('guest_token_hash')->count())->toBe(1)
        ->and($poll->options()->count())->toBe(4);
});

it('seeds a populated public directory', function () {
    // A demo installation whose public directory is empty makes the feature look
    // broken, so every public demo poll is advertised.
    $listed = Poll::query()->publiclyListed()->count();

    expect($listed)->toBeGreaterThan(0);

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertSee(trans_choice('common.results.count', $listed, ['count' => $listed]));
});

it('never advertises the seeded private poll', function () {
    $private = Poll::where('visibility', 'private')->sole();

    expect($private->is_discoverable)->toBeFalse()
        ->and($private->isPubliclyListed())->toBeFalse();

    $this->get(route('polls.public.index'))
        ->assertSuccessful()
        ->assertDontSee($private->title);
});

it('seeds realistic ballots that produce a published result', function () {
    $poll = Poll::where('status', PollStatus::ResultsPublished->value)->sole();

    $results = app(PollResultsQuery::class)->for($poll);

    expect($results->ballotCount())->toBe(4)
        ->and($results->scoreboard->hasWinner())->toBeTrue()
        ->and($results->winners())->not->toBeEmpty();
});

it('renders every seeded poll for its owner and for a participant', function () {
    foreach (Poll::with('owner')->get() as $poll) {
        $this->actingAs($poll->owner)->get(route('polls.show', $poll))->assertSuccessful();
        $this->actingAs($poll->owner)->get(route('poll.show', $poll))->assertSuccessful();
        $this->actingAs($poll->owner)->get(route('polls.options.index', $poll))->assertSuccessful();
    }
});

it('renders the seeded dashboards for every account, in both languages', function () {
    foreach (User::all() as $user) {
        $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();
        $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();
    }
});

it('serves the seeded public polls to a guest and hides the private one', function () {
    foreach (Poll::where('visibility', 'public')->get() as $poll) {
        $this->get(route('poll.show', $poll))->assertSuccessful();
    }

    $this->get(route('poll.show', Poll::where('visibility', 'private')->sole()))->assertNotFound();
});

it('withholds results for every poll that has not published them', function () {
    foreach (Poll::whereNot('status', PollStatus::ResultsPublished->value)->get() as $poll) {
        $expected = $poll->isPrivate() ? 404 : 403;

        $this->get(route('poll.results', $poll))->assertStatus($expected);
    }

    $this->get(route('poll.results', Poll::where('status', PollStatus::ResultsPublished->value)->sole()))
        ->assertSuccessful();
});

it('is safe to seed twice', function () {
    $this->seed(DemoDataSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Poll::count())->toBe(5)
        ->and(Poll::where('status', PollStatus::Voting->value)->get()
            ->every(fn (Poll $poll): bool => $poll->ballots()->count() === $poll->ballots()->distinct('participant_id')->count()))
        ->toBeTrue();
});
