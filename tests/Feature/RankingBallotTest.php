<?php

declare(strict_types=1);

use App\Enums\PollActivityEvent;
use App\Enums\PollStatus;
use App\Models\BallotPreference;
use App\Models\Poll;
use App\Models\PollOption;
use App\Queries\Polls\PollResultsQuery;

it('accepts a complete ranking', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta', 'Gamma']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options['Gamma']->id => 1,
                $options['Alpha']->id => 2,
                $options['Beta']->id => 3,
            ],
        ])
        ->assertRedirect(route('poll.receipt', $poll))
        ->assertSessionHas('status', __('ballots.submitted'));

    $ballot = $poll->ballots()->sole();

    expect($ballot->preferences()->count())->toBe(3)
        ->and($ballot->preferences()->where('poll_option_id', $options['Gamma']->id)->value('rank'))->toBe(1)
        ->and($ballot->submitted_at)->not->toBeNull();
});

it('shows the voting form with the options', function () {
    $voter = verifiedUser();
    [$poll] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)
        ->get(route('poll.ballot.create', $poll))
        ->assertSuccessful()
        ->assertSee(__('ballots.ranking.heading'))
        ->assertSee('Alpha')
        ->assertSee('Beta');
});

it('rejects a ranking that leaves an option out', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta', 'Gamma']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options['Alpha']->id => 1,
                $options['Beta']->id => 2,
            ],
        ])
        ->assertSessionHasErrors('rankings');

    expect($poll->ballots()->count())->toBe(0);
});

it('rejects a ranking that repeats a position', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta', 'Gamma']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options['Alpha']->id => 1,
                $options['Beta']->id => 1,
                $options['Gamma']->id => 2,
            ],
        ])
        ->assertSessionHasErrors(['rankings' => __('ballots.errors.duplicate_rank')]);

    expect($poll->ballots()->count())->toBe(0);
});

it('rejects a ranking with a position outside the range', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options['Alpha']->id => 1,
                $options['Beta']->id => 7,
            ],
        ])
        ->assertSessionHasErrors();

    expect($poll->ballots()->count())->toBe(0);
});

it('rejects a ranking that names an option from another poll', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $foreign = PollOption::factory()->create();

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [
                $options['Alpha']->id => 1,
                $foreign->id => 2,
            ],
        ])
        ->assertSessionHasErrors('rankings');

    expect($poll->ballots()->count())->toBe(0)
        ->and(BallotPreference::count())->toBe(0);
});

it('never trusts the browser ordering: the server rebuilds the ranks it stores', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta', 'Gamma']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [
            $options['Beta']->id => 3,
            $options['Gamma']->id => 1,
            $options['Alpha']->id => 2,
        ],
    ]);

    $stored = $poll->ballots()->sole()->preferences()
        ->orderBy('rank')
        ->pluck('poll_option_id')
        ->all();

    expect($stored)->toBe([$options['Gamma']->id, $options['Alpha']->id, $options['Beta']->id]);
});

it('lets a participant change their ballot while the poll allows it', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 2, $options['Beta']->id => 1],
        ])
        ->assertSessionHas('status', __('ballots.updated'));

    expect($poll->ballots()->count())->toBe(1)
        ->and(BallotPreference::count())->toBe(2)
        ->and($poll->ballots()->sole()->preferences()->where('rank', 1)->value('poll_option_id'))
        ->toBe($options['Beta']->id);
});

it('refuses a change when the poll forbids ballot edits', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta'], ['allow_ballot_edits' => false]);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($voter)
        ->from(route('poll.receipt', $poll))
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 2, $options['Beta']->id => 1],
        ])
        ->assertSessionHas('error', __('ballots.errors.already_submitted'));

    expect($poll->ballots()->sole()->preferences()->where('rank', 1)->value('poll_option_id'))
        ->toBe($options['Alpha']->id);
});

it('sends a voter with a locked ballot to their receipt instead of the form', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta'], ['allow_ballot_edits' => false]);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($voter)
        ->get(route('poll.ballot.create', $poll))
        ->assertRedirect(route('poll.receipt', $poll));
});

it('lets a public guest vote after giving a name', function () {
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $joined = $this->post(route('poll.participant.store', $poll), ['display_name' => 'Guest Visitor']);

    $this->withCookies(carriedCookies($joined))
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ])
        ->assertRedirect(route('poll.receipt', $poll));

    expect($poll->ballots()->count())->toBe(1)
        ->and($poll->ballots()->sole()->participant->display_name)->toBe('Guest Visitor');
});

it('asks a nameless guest for a name before voting', function () {
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->get(route('poll.ballot.create', $poll))
        ->assertRedirect(route('poll.show', $poll))
        ->assertSessionHas('error', __('ballots.errors.no_participant'));

    expect($poll->ballots()->count())->toBe(0);
});

it('shows a receipt with the recorded ranking and no totals', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Beta']->id => 1, $options['Alpha']->id => 2],
    ]);

    $this->actingAs($voter)
        ->get(route('poll.receipt', $poll))
        ->assertSuccessful()
        ->assertSee(__('ballots.receipt.heading'))
        ->assertSee(__('ballots.receipt.your_ranking'))
        ->assertSee('Beta')
        ->assertSee(__('ballots.receipt.results_note'));
});

it('records the ballot in the poll activity log', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $events = $poll->activityLogs()->pluck('event')->map(fn ($event): string => $event->value)->all();

    expect($events)->toContain(PollActivityEvent::BallotSubmitted->value);
});

it('scores a ranking poll correctly end to end', function () {
    $owner = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta', 'Gamma']);

    // Alpha 5, Beta 3, Gamma 1 with three options (2/1/0 per ballot).
    $ballots = [
        ['Alpha' => 1, 'Beta' => 2, 'Gamma' => 3],
        ['Alpha' => 1, 'Gamma' => 2, 'Beta' => 3],
        ['Beta' => 1, 'Alpha' => 2, 'Gamma' => 3],
    ];

    foreach ($ballots as $ranking) {
        $voter = verifiedUser();
        $payload = [];

        foreach ($ranking as $subject => $rank) {
            $payload[$options[$subject]->id] = $rank;
        }

        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), ['rankings' => $payload]);
    }

    $poll->refresh()->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $results = app(PollResultsQuery::class)->for($poll->fresh());

    expect($results->ballotCount())->toBe(3)
        ->and($results->scoreboard->entryFor($options['Alpha']->id)->score)->toBe(5)
        ->and($results->scoreboard->entryFor($options['Beta']->id)->score)->toBe(3)
        ->and($results->scoreboard->entryFor($options['Gamma']->id)->score)->toBe(1)
        ->and($results->scoreboard->winnerOptionIds)->toBe([$options['Alpha']->id]);
});

it('cannot be voted on outside the voting phase', function (string $state) {
    $voter = verifiedUser();
    $poll = Poll::factory()->{$state}()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ])
        ->assertForbidden();

    expect($poll->ballots()->count())->toBe(0);
})->with([['collectingOptions'], ['closed'], ['resultsPublished'], ['cancelled']]);
