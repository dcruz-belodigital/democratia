<?php

declare(strict_types=1);

use App\Enums\PollStatus;
use App\Models\Ballot;
use App\Models\BallotPreference;
use App\Models\BallotSelection;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\PollOption;
use App\Queries\Polls\PollResultsQuery;
use Illuminate\Support\Facades\DB;

/**
 * Casts real ballots and then publishes, so the page under test is rendered from
 * stored ballots rather than from fixtures.
 *
 * @param  array<int, array<string, int>>  $rankings  subject => rank per ballot
 * @return array{0: Poll, 1: array<string, PollOption>}
 */
function publishedRankingPoll(array $subjects, array $rankings, array $attributes = []): array
{
    $poll = Poll::factory()->voting()->create($attributes);
    $options = optionsFor($poll, $subjects);

    foreach ($rankings as $ranking) {
        $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();

        foreach ($ranking as $subject => $rank) {
            BallotPreference::create([
                'ballot_id' => $ballot->getKey(),
                'poll_option_id' => $options[$subject]->id,
                'rank' => $rank,
            ]);
        }
    }

    $poll->forceFill([
        'status' => PollStatus::ResultsPublished,
        'results_published_at' => now(),
    ])->save();

    return [$poll->fresh(), $options];
}

it('shows the winner, the totals and the ballot count', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta', 'Gamma'], [
        ['Alpha' => 1, 'Beta' => 2, 'Gamma' => 3],
        ['Alpha' => 1, 'Gamma' => 2, 'Beta' => 3],
        ['Beta' => 1, 'Alpha' => 2, 'Gamma' => 3],
    ]);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.winner.single'))
        ->assertSee('Alpha')
        ->assertSee(__('results.table.points'))
        ->assertSee(__('results.summary.ballots'))
        ->assertSeeInOrder(['Alpha', 'Beta', 'Gamma']);
});

it('draws each score as a share of the winner\'s', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta', 'Gamma'], [
        ['Alpha' => 1, 'Beta' => 2, 'Gamma' => 3],
        ['Alpha' => 1, 'Gamma' => 2, 'Beta' => 3],
        ['Beta' => 1, 'Alpha' => 2, 'Gamma' => 3],
    ]);

    $response = $this->get(route('poll.results', $poll))->assertSuccessful();

    // The winner's bar is full width and green; the rest are proportional. Hidden
    // from assistive technology because the score beside it says the same thing.
    expect($response->getContent())
        ->toContain('width: 100%')
        ->toContain('bg-success')
        ->toContain('aria-hidden="true"');
});

it('draws no share bars when nothing was scored', function () {
    $poll = Poll::factory()->resultsPublished()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    // No ballots, so every score is zero and a proportional bar is meaningless.
    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertDontSee('width: 100%', escape: false);
});

it('shows the ranking distribution by position', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], [
        ['Alpha' => 1, 'Beta' => 2],
        ['Alpha' => 1, 'Beta' => 2],
        ['Beta' => 1, 'Alpha' => 2],
    ]);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.distribution.heading'))
        ->assertSee(__('results.distribution.help'));
});

it('reports a genuine tie as a tie rather than picking a winner', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], [
        ['Alpha' => 1, 'Beta' => 2],
        ['Beta' => 1, 'Alpha' => 2],
    ]);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.winner.tied'))
        ->assertSee(__('results.winner.tie_note'))
        ->assertSee(__('results.table.tied'))
        ->assertDontSee(__('results.winner.single'));
});

it('shows the tie-break breakdown to the owner', function () {
    $owner = verifiedUser();
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], [
        ['Alpha' => 1, 'Beta' => 2],
        ['Beta' => 1, 'Alpha' => 2],
    ]);
    $poll->owner()->associate($owner)->save();

    $this->actingAs($owner)
        ->get(route('polls.results.show', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.tiebreak.heading'))
        ->assertSee(__('results.tiebreak.help'));
});

it('keeps the tie-break breakdown off the participant results page', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], [
        ['Alpha' => 1, 'Beta' => 2],
        ['Beta' => 1, 'Alpha' => 2],
    ]);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.winner.tied'))
        ->assertDontSee(__('results.tiebreak.heading'));
});

it('says plainly that there is no result when nobody voted', function () {
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], []);

    $this->get(route('poll.results', $poll))
        ->assertSuccessful()
        ->assertSee(__('results.winner.none'))
        ->assertDontSee(__('results.winner.single'));
});

it('distinguishes invited, identified and voted counts on a private poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    foreach (range(1, 3) as $ignored) {
        PollInvitation::factory()->create([
            'poll_id' => $poll->getKey(),
            'user_id' => verifiedUser()->getKey(),
        ]);
    }

    // Two people identified themselves, only one of them voted.
    $voter = participantFor($poll, verifiedUser());
    participantFor($poll, verifiedUser());

    $ballot = Ballot::factory()->forParticipant($voter)->create();
    BallotPreference::create(['ballot_id' => $ballot->getKey(), 'poll_option_id' => $options['Alpha']->id, 'rank' => 1]);
    BallotPreference::create(['ballot_id' => $ballot->getKey(), 'poll_option_id' => $options['Beta']->id, 'rank' => 2]);

    $poll->forceFill(['status' => PollStatus::ResultsPublished, 'results_published_at' => now()])->save();

    $response = $this->actingAs($owner)->get(route('polls.results.show', $poll))->assertSuccessful();
    $html = $response->getContent();

    expect($html)->toContain(__('results.summary.invited'))
        ->toContain(__('results.summary.participants'))
        ->toContain(__('results.summary.ballots'));
});

it('shows approval percentages instead of Borda points', function () {
    $poll = Poll::factory()->voting()->approval(2)->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    foreach (range(1, 2) as $ignored) {
        $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();
        BallotSelection::create([
            'ballot_id' => $ballot->getKey(),
            'poll_option_id' => $options['Alpha']->id,
        ]);
    }

    $poll->forceFill(['status' => PollStatus::ResultsPublished, 'results_published_at' => now()])->save();

    $this->get(route('poll.results', $poll->fresh()))
        ->assertSuccessful()
        ->assertSee(__('results.table.approvals'))
        ->assertSee(__('results.table.percentage'))
        ->assertDontSee(__('results.table.points'))
        ->assertDontSee(__('results.distribution.heading'));
});

it('produces a result that can be recomputed from the stored ballots', function () {
    [$poll, $options] = publishedRankingPoll(['Alpha', 'Beta', 'Gamma'], [
        ['Alpha' => 1, 'Beta' => 2, 'Gamma' => 3],
        ['Alpha' => 1, 'Gamma' => 2, 'Beta' => 3],
    ]);

    $query = app(PollResultsQuery::class);

    $first = $query->for($poll);
    $second = $query->for($poll->fresh());

    expect($first->scoreboard->winnerOptionIds)->toBe($second->scoreboard->winnerOptionIds)
        ->and($first->scoreboard->entryFor($options['Alpha']->id)->score)
        ->toBe($second->scoreboard->entryFor($options['Alpha']->id)->score);
});

it('exports the result as a streamed CSV with the metadata header', function () {
    $owner = verifiedUser();
    [$poll] = publishedRankingPoll(['Alpha', 'Beta'], [
        ['Alpha' => 1, 'Beta' => 2],
    ]);
    $poll->owner()->associate($owner)->save();

    $response = $this->actingAs($owner)->get(route('polls.results.export', $poll));

    $response->assertSuccessful()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();

    expect($csv)->toContain(__('results.export.meta.poll'))
        ->toContain(__('results.export.meta.ballots'))
        ->toContain(__('results.export.columns.position'))
        ->toContain('Alpha')
        ->toContain('Beta');
});

it('keeps the results page query count flat as ballots are added', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    $addBallots = function (int $count) use ($poll, $options): void {
        foreach (range(1, $count) as $ignored) {
            $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();
            BallotPreference::create(['ballot_id' => $ballot->getKey(), 'poll_option_id' => $options['Alpha']->id, 'rank' => 1]);
            BallotPreference::create(['ballot_id' => $ballot->getKey(), 'poll_option_id' => $options['Beta']->id, 'rank' => 2]);
        }
    };

    $addBallots(2);
    $poll->forceFill(['status' => PollStatus::ResultsPublished, 'results_published_at' => now()])->save();

    $measure = function () use ($owner, $poll): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($owner)->get(route('polls.results.show', $poll))->assertSuccessful();

        $count = count(DB::getRawQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $withTwo = $measure();

    $addBallots(8);

    expect($measure())->toBe($withTwo);
});
