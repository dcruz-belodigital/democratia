<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Models\BallotSelection;
use App\Models\Poll;
use App\Models\PollOption;
use App\Queries\Polls\PollResultsQuery;

/**
 * @return array{0: Poll, 1: array<string, PollOption>}
 */
function approvalPoll(array $subjects, int $limit = 2, array $attributes = []): array
{
    $poll = Poll::factory()->voting()->approval($limit)->create($attributes);

    return [$poll, optionsFor($poll, $subjects)];
}

it('accepts a valid selection', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta', 'Gamma'], limit: 2);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'selections' => [$options['Alpha']->id, $options['Gamma']->id],
        ])
        ->assertRedirect(route('poll.receipt', $poll));

    $ballot = $poll->ballots()->sole();

    expect($ballot->selections()->count())->toBe(2)
        ->and($ballot->selections()->pluck('poll_option_id')->sort()->values()->all())
        ->toBe(collect([$options['Alpha']->id, $options['Gamma']->id])->sort()->values()->all());
});

it('shows the approval form with the selection limit', function () {
    $voter = verifiedUser();
    [$poll] = approvalPoll(['Alpha', 'Beta', 'Gamma'], limit: 2);

    $this->actingAs($voter)
        ->get(route('poll.ballot.create', $poll))
        ->assertSuccessful()
        ->assertSee(__('ballots.approval.heading'))
        ->assertSee(__('ballots.approval.instructions_many', ['max' => 2]));
});

it('enforces the selection limit even though the browser disables extra boxes', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta', 'Gamma'], limit: 2);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'selections' => [$options['Alpha']->id, $options['Beta']->id, $options['Gamma']->id],
        ])
        ->assertSessionHasErrors('selections');

    expect($poll->ballots()->count())->toBe(0)
        ->and(BallotSelection::count())->toBe(0);
});

it('requires at least one selection', function () {
    $voter = verifiedUser();
    [$poll] = approvalPoll(['Alpha', 'Beta']);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), ['selections' => []])
        ->assertSessionHasErrors('selections');

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [])
        ->assertSessionHasErrors('selections');

    expect($poll->ballots()->count())->toBe(0);
});

it('rejects a repeated selection', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta'], limit: 2);

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'selections' => [$options['Alpha']->id, $options['Alpha']->id],
        ])
        ->assertSessionHasErrors('selections.0');

    expect($poll->ballots()->count())->toBe(0);
});

it('rejects a selection from another poll', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta'], limit: 2);
    $foreign = PollOption::factory()->create();

    $this->actingAs($voter)
        ->post(route('poll.ballot.store', $poll), [
            'selections' => [$options['Alpha']->id, $foreign->id],
        ])
        ->assertSessionHasErrors(['selections' => __('ballots.errors.unknown_option')]);

    expect($poll->ballots()->count())->toBe(0);
});

it('allows changing a selection', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta'], limit: 1);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'selections' => [$options['Alpha']->id],
    ]);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'selections' => [$options['Beta']->id],
    ]);

    expect($poll->ballots()->count())->toBe(1)
        ->and(BallotSelection::count())->toBe(1)
        ->and($poll->ballots()->sole()->selections()->value('poll_option_id'))->toBe($options['Beta']->id);
});

it('totals approvals correctly end to end', function () {
    [$poll, $options] = approvalPoll(['Alpha', 'Beta', 'Gamma'], limit: 2);

    $selections = [
        ['Alpha', 'Beta'],
        ['Alpha'],
        ['Alpha', 'Gamma'],
    ];

    foreach ($selections as $chosen) {
        $this->actingAs(verifiedUser())->post(route('poll.ballot.store', $poll), [
            'selections' => array_map(fn (string $subject): int => $options[$subject]->id, $chosen),
        ]);
    }

    $poll->refresh()->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $results = app(PollResultsQuery::class)->for($poll->fresh());
    $board = $results->scoreboard;

    expect($results->ballotCount())->toBe(3)
        ->and($board->entryFor($options['Alpha']->id)->score)->toBe(3)
        ->and($board->entryFor($options['Beta']->id)->score)->toBe(1)
        ->and($board->entryFor($options['Gamma']->id)->score)->toBe(1)
        ->and($board->winnerOptionIds)->toBe([$options['Alpha']->id])
        ->and($board->entryFor($options['Alpha']->id)->shareOfBallots(3))->toBe(100.0);
});

it('reports an approval tie as a tie', function () {
    [$poll, $options] = approvalPoll(['Alpha', 'Beta'], limit: 1);

    $this->actingAs(verifiedUser())->post(route('poll.ballot.store', $poll), [
        'selections' => [$options['Alpha']->id],
    ]);
    $this->actingAs(verifiedUser())->post(route('poll.ballot.store', $poll), [
        'selections' => [$options['Beta']->id],
    ]);

    $poll->refresh()->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $board = app(PollResultsQuery::class)->for($poll->fresh())->scoreboard;

    expect($board->isTiedAtTheTop())->toBeTrue()
        ->and($board->winnerOptionIds)->toHaveCount(2)
        ->and($board->entryFor($options['Alpha']->id)->position)->toBe(1)
        ->and($board->entryFor($options['Beta']->id)->position)->toBe(1);
});

it('shows a receipt listing the chosen options', function () {
    $voter = verifiedUser();
    [$poll, $options] = approvalPoll(['Alpha', 'Beta'], limit: 1);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'selections' => [$options['Beta']->id],
    ]);

    $this->actingAs($voter)
        ->get(route('poll.receipt', $poll))
        ->assertSuccessful()
        ->assertSee(__('ballots.receipt.your_selection'))
        ->assertSee('Beta');
});

it('tells a voter when they have reached the selection limit', function () {
    $voter = verifiedUser();
    [$poll] = approvalPoll(['Alpha', 'Beta', 'Gamma'], limit: 2);

    $response = $this->actingAs($voter)->get(route('poll.ballot.create', $poll))->assertSuccessful();

    $response->assertSee(__('ballots.approval.limit_reached'))
        ->assertSee(__('ballots.approval.selected_count', ['count' => 0, 'max' => 2]));

    // The extra boxes are disabled at the limit as a courtesy. The server refuses
    // an over-limit ballot regardless, which the rejection tests above cover.
    expect($response->getContent())->toContain('atLimit');
});

it('shows the singular instruction when only one selection is allowed', function () {
    $voter = verifiedUser();
    [$poll] = approvalPoll(['Alpha', 'Beta'], limit: 1);

    $this->actingAs($voter)
        ->get(route('poll.ballot.create', $poll))
        ->assertSee(__('ballots.approval.instructions_one'));
});
