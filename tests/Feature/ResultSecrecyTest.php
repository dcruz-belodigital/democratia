<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Exceptions\PollResultsNotPublished;
use App\Models\Ballot;
use App\Models\BallotPreference;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use App\Queries\Polls\PollResultsQuery;

/**
 * Builds a poll in the given phase with two real ballots behind it, so any leak
 * would show up as a number in the response.
 *
 * @return array{0: Poll, 1: array<string, PollOption>}
 */
function pollWithBallots(string $state, ?User $owner = null): array
{
    $poll = Poll::factory()->forOwner($owner ?? verifiedUser())->{$state}()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    foreach ([1, 2] as $ignored) {
        $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();

        BallotPreference::create([
            'ballot_id' => $ballot->getKey(),
            'poll_option_id' => $options['Alpha']->id,
            'rank' => 1,
        ]);
        BallotPreference::create([
            'ballot_id' => $ballot->getKey(),
            'poll_option_id' => $options['Beta']->id,
            'rank' => 2,
        ]);
    }

    return [$poll, $options];
}

it('refuses the public results endpoint before publication', function (string $state) {
    [$poll] = pollWithBallots($state);

    $this->get(route('poll.results', $poll))->assertForbidden();
})->with([['voting'], ['closed']]);

it('refuses the owner\'s results endpoint before publication', function (string $state) {
    $owner = verifiedUser();
    [$poll] = pollWithBallots($state, $owner);

    $this->actingAs($owner)->get(route('polls.results.show', $poll))->assertForbidden();
    $this->actingAs($owner)->get(route('polls.results.export', $poll))->assertForbidden();
})->with([['voting'], ['closed']]);

it('refuses to compute totals at all before publication', function () {
    [$poll] = pollWithBallots('closed');

    expect(fn () => app(PollResultsQuery::class)->for($poll))
        ->toThrow(PollResultsNotPublished::class);
});

it('puts no result data in the owner\'s management page while voting', function () {
    $owner = verifiedUser();
    [$poll, $options] = pollWithBallots('voting', $owner);

    $response = $this->actingAs($owner)->get(route('polls.show', $poll));
    $html = $response->assertSuccessful()->getContent();

    // Turnout is allowed; option totals are not.
    expect($html)->toContain(__('polls.show.participation_note'))
        ->not->toContain(__('results.table.points'))
        ->not->toContain(__('results.winner.single'))
        ->not->toContain(__('results.distribution.heading'));

    // No hidden markup and no link offering results.
    $response->assertDontSee(route('polls.results.show', $poll), escape: false)
        ->assertDontSee(route('poll.results', $poll), escape: false);
});

it('puts no result data on the participant page while voting', function () {
    [$poll] = pollWithBallots('voting');

    $response = $this->get(route('poll.show', $poll));

    $response->assertSuccessful()
        ->assertDontSee(__('results.table.points'))
        ->assertDontSee(__('results.winner.single'))
        ->assertDontSee(route('poll.results', $poll), escape: false);
});

it('puts no result data on a voter\'s receipt', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($voter)
        ->get(route('poll.receipt', $poll))
        ->assertSuccessful()
        ->assertSee(__('ballots.receipt.results_note'))
        ->assertDontSee(__('results.table.points'))
        ->assertDontSee(route('poll.results', $poll), escape: false);
});

it('offers no results button on a dashboard card before publication', function () {
    $owner = verifiedUser();
    [$poll] = pollWithBallots('voting', $owner);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee(__('polls.card.action_view_results'));
});

it('shows results to everyone who can see the poll once published', function () {
    $owner = verifiedUser();
    [$poll] = pollWithBallots('resultsPublished', $owner);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.heading'))
        ->assertSee('Alpha');

    $this->actingAs($owner)->get(route('polls.results.show', $poll))->assertSuccessful();
});

it('authorizes the CSV export to the owner alone', function () {
    $owner = verifiedUser();
    [$poll] = pollWithBallots('resultsPublished', $owner);

    $this->get(route('polls.results.export', $poll))->assertRedirect(route('login'));
    $this->actingAs(verifiedUser())->get(route('polls.results.export', $poll))->assertNotFound();

    $response = $this->actingAs($owner)->get(route('polls.results.export', $poll));

    $response->assertSuccessful()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();

    expect($csv)->toContain('Alpha')
        ->toContain(__('results.export.columns.option'));
});

it('stops results reappearing after they are withdrawn', function () {
    $owner = verifiedUser();
    [$poll] = pollWithBallots('resultsPublished', $owner);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::UnpublishResults->value,
    ]));

    $this->get(route('poll.results', $poll))->assertForbidden();

    // Reconciliation must not immediately publish them again.
    $this->get(route('poll.show', $poll))->assertSuccessful();
    $this->get(route('poll.results', $poll))->assertForbidden();
});

it('keeps private published results away from uninvited people', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->resultsPublished()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs(verifiedUser())->get(route('poll.results', $poll))->assertNotFound();
    $this->get(route('poll.results', $poll))->assertNotFound();
    $this->actingAs($owner)->get(route('poll.results', $poll))->assertSuccessful();
});

it('respects anonymity by never naming voters in published results', function () {
    $owner = verifiedUser();
    $voter = verifiedUser(['name' => 'Zelda Voter']);

    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $poll->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $this->actingAs($owner)
        ->get(route('polls.results.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.summary.anonymous'))
        ->assertDontSee('Zelda Voter');
});

it('lists participants when the owner turned anonymity off', function () {
    $owner = verifiedUser();
    $voter = verifiedUser(['name' => 'Zelda Voter']);

    $poll = Poll::factory()->forOwner($owner)->voting()->identifiedResults()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $poll->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $this->actingAs($owner)
        ->get(route('polls.results.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.summary.identified'))
        ->assertSee('Zelda Voter');
});

it('names a historical guest in published results without exposing their token', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->identifiedResults()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    // A participant from before accounts were required. Their ballot still
    // counts and their name is still shown; the token hash never leaves the row.
    $legacy = legacyGuestParticipantFor($poll, 'Visitor from the link');
    $ballot = $poll->ballots()->create([
        'participant_id' => $legacy->getKey(),
        'submitted_at' => now(),
    ]);
    $ballot->preferences()->createMany([
        ['poll_option_id' => $options['Alpha']->id, 'rank' => 1],
        ['poll_option_id' => $options['Beta']->id, 'rank' => 2],
    ]);

    $hash = $legacy->guest_token_hash;

    $poll->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    $this->actingAs($owner)
        ->get(route('polls.results.show', $poll))
        ->assertSuccessful()
        ->assertSee('Visitor from the link')
        ->assertSee(__('results.participants.legacy_guest'))
        ->assertDontSee($hash);
});
