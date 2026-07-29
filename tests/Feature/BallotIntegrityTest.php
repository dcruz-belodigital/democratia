<?php

declare(strict_types=1);

use App\Actions\Ballots\SubmitRankingBallot;
use App\Data\RankingBallotInput;
use App\Exceptions\BallotEditsNotAllowed;
use App\Exceptions\PollNotAcceptingBallots;
use App\Models\Ballot;
use App\Models\BallotPreference;
use App\Models\Poll;
use App\Models\PollInvitation;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('allows only one ballot per participant per poll', function () {
    [$poll] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $participant = participantFor($poll, verifiedUser());

    Ballot::factory()->forParticipant($participant)->create();

    expect(fn () => Ballot::factory()->forParticipant($participant)->create())
        ->toThrow(QueryException::class);

    expect($poll->ballots()->count())->toBe(1);
});

it('does not create two ballots when a submission is repeated', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $payload = ['rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2]];

    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), $payload);
    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), $payload);
    $this->actingAs($voter)->post(route('poll.ballot.store', $poll), $payload);

    expect($poll->ballots()->count())->toBe(1)
        ->and(BallotPreference::count())->toBe(2);
});

it('replaces the previous preferences atomically when a ballot is edited', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta', 'Gamma']);
    $participant = participantFor($poll, $voter);

    $submit = app(SubmitRankingBallot::class);

    $submit->handle($poll, $participant, new RankingBallotInput([
        $options['Alpha']->id => 1,
        $options['Beta']->id => 2,
        $options['Gamma']->id => 3,
    ]), $voter);

    $submit->handle($poll->fresh(), $participant, new RankingBallotInput([
        $options['Gamma']->id => 1,
        $options['Beta']->id => 2,
        $options['Alpha']->id => 3,
    ]), $voter);

    expect(BallotPreference::count())->toBe(3)
        ->and($poll->ballots()->sole()->preferences()->orderBy('rank')->pluck('poll_option_id')->all())
        ->toBe([$options['Gamma']->id, $options['Beta']->id, $options['Alpha']->id]);
});

it('keeps the original submission time when a ballot is edited', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $participant = participantFor($poll, $voter);
    $submit = app(SubmitRankingBallot::class);

    $first = CarbonImmutable::now()->subHour();

    CarbonImmutable::setTestNow($first);
    $submit->handle($poll, $participant, new RankingBallotInput([
        $options['Alpha']->id => 1, $options['Beta']->id => 2,
    ]), $voter);
    CarbonImmutable::setTestNow();

    $submit->handle($poll->fresh(), $participant, new RankingBallotInput([
        $options['Beta']->id => 1, $options['Alpha']->id => 2,
    ]), $voter);

    $ballot = $poll->ballots()->sole();

    expect($ballot->submitted_at->format('Y-m-d H:i'))->toBe($first->format('Y-m-d H:i'))
        ->and($ballot->updated_at->greaterThan($ballot->submitted_at))->toBeTrue();
});

it('refuses a ballot once voting has closed', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $participant = participantFor($poll, $voter);

    $poll->forceFill(['voting_close_at' => CarbonImmutable::now()->subMinute()])->save();

    expect(fn () => app(SubmitRankingBallot::class)->handle($poll->fresh(), $participant, new RankingBallotInput([
        $options['Alpha']->id => 1,
        $options['Beta']->id => 2,
    ])))->toThrow(PollNotAcceptingBallots::class);

    expect($poll->ballots()->count())->toBe(0);
});

it('refuses an edit when the poll forbids it, even from the action', function () {
    $voter = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta'], ['allow_ballot_edits' => false]);
    $participant = participantFor($poll, $voter);
    $submit = app(SubmitRankingBallot::class);

    $submit->handle($poll, $participant, new RankingBallotInput([
        $options['Alpha']->id => 1, $options['Beta']->id => 2,
    ]), $voter);

    expect(fn () => $submit->handle($poll->fresh(), $participant, new RankingBallotInput([
        $options['Beta']->id => 1, $options['Alpha']->id => 2,
    ]), $voter))->toThrow(BallotEditsNotAllowed::class);
});

it('enforces one preference per option and one option per rank at database level', function () {
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();

    BallotPreference::create([
        'ballot_id' => $ballot->getKey(),
        'poll_option_id' => $options['Alpha']->id,
        'rank' => 1,
    ]);

    expect(fn () => BallotPreference::create([
        'ballot_id' => $ballot->getKey(),
        'poll_option_id' => $options['Alpha']->id,
        'rank' => 2,
    ]))->toThrow(QueryException::class);

    expect(fn () => BallotPreference::create([
        'ballot_id' => $ballot->getKey(),
        'poll_option_id' => $options['Beta']->id,
        'rank' => 1,
    ]))->toThrow(QueryException::class);
});

it('refuses to delete an option any ballot refers to', function () {
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    $ballot = Ballot::factory()->forParticipant(participantFor($poll, verifiedUser()))->create();

    BallotPreference::create([
        'ballot_id' => $ballot->getKey(),
        'poll_option_id' => $options['Alpha']->id,
        'rank' => 1,
    ]);

    expect(fn () => DB::table('poll_options')->where('id', $options['Alpha']->id)->delete())
        ->toThrow(QueryException::class);
});

it('refuses to delete a user who has participated', function () {
    $voter = verifiedUser();
    [$poll] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);
    participantFor($poll, $voter);

    expect(fn () => DB::table('users')->where('id', $voter->getKey())->delete())
        ->toThrow(QueryException::class);
});

it('refuses to delete a user who owns a poll', function () {
    $owner = verifiedUser();
    Poll::factory()->forOwner($owner)->draft()->create();

    expect(fn () => DB::table('users')->where('id', $owner->getKey())->delete())
        ->toThrow(QueryException::class);
});

it('never lets one participant vote as another', function () {
    $first = verifiedUser();
    $second = verifiedUser();
    [$poll, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $payload = ['rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2]];

    $this->actingAs($first)->post(route('poll.ballot.store', $poll), $payload);
    $this->actingAs($second)->post(route('poll.ballot.store', $poll), $payload);

    expect($poll->ballots()->count())->toBe(2)
        ->and($poll->participants()->count())->toBe(2);
});

it('keeps a revoked participant\'s ballot but blocks further changes', function () {
    $owner = verifiedUser();
    $invitee = verifiedUser();

    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->voting()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);
    $invitation = PollInvitation::factory()->create([
        'poll_id' => $poll->getKey(),
        'user_id' => $invitee->getKey(),
    ]);

    $this->actingAs($invitee)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ])->assertRedirect(route('poll.receipt', $poll));

    $this->actingAs($owner)
        ->delete(route('polls.invitations.destroy', ['poll' => $poll, 'invitation' => $invitation]));

    // The ballot survives for audit integrity...
    expect($poll->ballots()->count())->toBe(1);

    // ...but the revoked participant cannot change it or see the poll again.
    $this->actingAs($invitee)->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Beta']->id => 1, $options['Alpha']->id => 2],
    ])->assertNotFound();

    expect($poll->ballots()->sole()->preferences()->where('rank', 1)->value('poll_option_id'))
        ->toBe($options['Alpha']->id);
});
