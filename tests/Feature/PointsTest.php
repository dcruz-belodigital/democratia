<?php

declare(strict_types=1);

use App\Actions\Points\AwardPoints;
use App\Actions\Points\AwardProfileCompletionPoints;
use App\Actions\Points\ReversePollPoints;
use App\Enums\PointRule;
use App\Enums\PollStatus;
use App\Enums\PollTransition;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use App\Models\UserAchievement;

function pointsFor(User $user, PointRule $rule): int
{
    return (int) PointTransaction::query()->whereBelongsTo($user)->where('rule', $rule->value)->sum('points');
}

function unlockedAchievement(User $user, string $key): bool
{
    return UserAchievement::query()
        ->whereBelongsTo($user)
        ->where('achievement_key', $key)
        ->whereNotNull('unlocked_at')
        ->exists();
}

/*
|--------------------------------------------------------------------------
| The ledger itself
|--------------------------------------------------------------------------
*/

it('awards a rule exactly once however many times it is triggered', function () {
    $user = verifiedUser();
    $poll = Poll::factory()->forOwner($user)->collectingOptions()->create();
    $award = app(AwardPoints::class);

    $first = $award->handle($user, PointRule::PollPublished, $poll);
    $second = $award->handle($user, PointRule::PollPublished, $poll);
    $third = $award->handle($user, PointRule::PollPublished, $poll);

    expect($first)->not->toBeNull()
        ->and($second)->toBeNull()
        ->and($third)->toBeNull()
        ->and(PointTransaction::count())->toBe(1)
        ->and($user->fresh()->points())->toBe(PointRule::PollPublished->points());
});

it('keeps the cached balance equal to the ledger', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    $award->handle($user, PointRule::ProfileCompleted);
    $award->handle($user, PointRule::PollPublished, Poll::factory()->forOwner($user)->create());

    $ledger = (int) PointTransaction::whereBelongsTo($user)->sum('points');

    expect($user->fresh()->points())->toBe($ledger)->toBe(15);
});

it('tells the same rule about different subjects apart', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    $award->handle($user, PointRule::PollPublished, Poll::factory()->forOwner($user)->create());
    $award->handle($user, PointRule::PollPublished, Poll::factory()->forOwner($user)->create());

    expect(PointTransaction::count())->toBe(2)
        ->and($user->fresh()->points())->toBe(10);
});

/*
|--------------------------------------------------------------------------
| Daily caps
|--------------------------------------------------------------------------
*/

it('stops awarding a rule once its daily ceiling is reached', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    // 2 points each, capped at 10 a day: five get through, the sixth does not.
    foreach (range(1, 6) as $index) {
        $award->handle($user, PointRule::PollOptionAccepted, PollOption::factory()->create());
    }

    expect(pointsFor($user, PointRule::PollOptionAccepted))->toBe(10)
        ->and($user->fresh()->points())->toBe(10);
});

it('refuses a whole award rather than a partial one at the ceiling', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    // 3 points each, capped at 15: five fit exactly, and the sixth is skipped
    // entirely rather than credited with the 0 points that remain.
    foreach (range(1, 6) as $index) {
        $award->handle($user, PointRule::BallotCompleted, PollOption::factory()->create());
    }

    expect(pointsFor($user, PointRule::BallotCompleted))->toBe(15);
});

it('draws the early bonus from the same allowance as the ballot it tops up', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    foreach (range(1, 4) as $index) {
        $award->handle($user, PointRule::BallotCompleted, PollOption::factory()->create());
    }

    // 12 of 15 spent. The bonus takes it to 13, and a fifth ballot would exceed it.
    $bonus = $award->handle($user, PointRule::EarlyParticipationBonus, PollOption::factory()->create());
    $fifth = $award->handle($user, PointRule::BallotCompleted, PollOption::factory()->create());

    expect($bonus)->not->toBeNull()
        ->and($fifth)->toBeNull()
        ->and($user->fresh()->points())->toBe(13);
});

it('does not cap the rules that need other people to earn', function () {
    $user = verifiedUser();
    $award = app(AwardPoints::class);

    foreach (range(1, 6) as $index) {
        $award->handle($user, PointRule::WinningOption, PollOption::factory()->create());
    }

    expect(pointsFor($user, PointRule::WinningOption))->toBe(30);
});

/*
|--------------------------------------------------------------------------
| Profile completion
|--------------------------------------------------------------------------
*/

it('awards profile completion when the address is confirmed', function () {
    $user = unverifiedUser(['locale' => 'en']);

    expect($user->points())->toBe(0);

    $this->actingAs($user)->get(URL::signedRoute('verification.verify', [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]));

    // Ten for the rule, plus five for the `welcome` achievement the same completion
    // unlocks. Both apply: the action is rewarded and the milestone is recorded, and
    // they are separate ledger entries under separate rules.
    expect(pointsFor($user, PointRule::ProfileCompleted))->toBe(10)
        ->and(pointsFor($user, PointRule::AchievementUnlocked))->toBe(5)
        ->and($user->fresh()->points())->toBe(15);
});

it('withholds profile completion until every part of the profile is there', function () {
    // Verified but with no chosen language: not yet complete.
    $user = verifiedUser(['locale' => null]);

    expect(app(AwardProfileCompletionPoints::class)->handle($user))->toBeNull()
        ->and($user->fresh()->points())->toBe(0);

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'pt-PT']);

    expect(pointsFor($user, PointRule::ProfileCompleted))->toBe(10)
        ->and($user->fresh()->points())->toBe(15);
});

it('awards profile completion only once however often the profile changes', function () {
    $user = verifiedUser(['locale' => 'en']);

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'pt-PT']);
    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'en']);
    $this->actingAs($user)->put(route('profile.update'), ['name' => 'Renamed', 'email' => $user->email]);

    // One completion award and one achievement unlock, however many times the
    // profile is edited afterwards.
    expect(PointTransaction::where('rule', PointRule::ProfileCompleted->value)->count())->toBe(1)
        ->and(PointTransaction::where('rule', PointRule::AchievementUnlocked->value)->count())->toBe(1)
        ->and($user->fresh()->points())->toBe(15);
});

/*
|--------------------------------------------------------------------------
| Publishing a poll
|--------------------------------------------------------------------------
*/

it('awards nothing for a draft', function () {
    $owner = verifiedUser(['locale' => 'en']);

    $this->actingAs($owner)->post(route('polls.store'), pollPayload())->assertSessionHasNoErrors();

    expect(Poll::sole()->status)->toBe(PollStatus::Draft)
        ->and(pointsFor($owner, PointRule::PollPublished))->toBe(0);
});

it('awards the owner when a poll is published', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Publish->value,
    ]));

    expect(pointsFor($owner, PointRule::PollPublished))->toBe(5);
});

it('does not award publishing twice when the same transition is replayed', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    foreach (range(1, 3) as $attempt) {
        $this->actingAs($owner)->post(route('polls.transitions.store', [
            'poll' => $poll,
            'transition' => PollTransition::Publish->value,
        ]));
    }

    expect(pointsFor($owner, PointRule::PollPublished))->toBe(5);
});

/*
|--------------------------------------------------------------------------
| Contributed options
|--------------------------------------------------------------------------
*/

it('awards a contributed option when voting opens, not when it is submitted', function () {
    $owner = verifiedUser();
    $contributor = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->openToParticipants()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($contributor)->post(route('poll.options.store', $poll), [
        'subject' => 'Gerês',
        'description' => 'Waterfalls.',
    ])->assertSessionHasNoErrors();

    expect(pointsFor($contributor, PointRule::PollOptionAccepted))->toBe(0);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    expect(pointsFor($contributor, PointRule::PollOptionAccepted))->toBe(2);
});

it('awards nothing for an option withdrawn before voting opens', function () {
    $owner = verifiedUser();
    $contributor = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->openToParticipants()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($contributor)->post(route('poll.options.store', $poll), [
        'subject' => 'Gerês',
        'description' => 'Waterfalls.',
    ]);

    $option = $poll->options()->where('subject', 'Gerês')->sole();

    $this->actingAs($contributor)->delete(route('poll.options.destroy', ['poll' => $poll, 'option' => $option]));

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    // Nothing was ever credited, so there is nothing to reverse.
    expect(pointsFor($contributor, PointRule::PollOptionAccepted))->toBe(0);
});

it('awards an owner nothing for options they added to their own poll', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->post(route('polls.options.store', $poll), [
        'subject' => 'Gerês',
        'description' => 'Waterfalls.',
    ]);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::StartVoting->value,
    ]));

    expect(pointsFor($owner, PointRule::PollOptionAccepted))->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Completing a poll
|--------------------------------------------------------------------------
*/

it('awards completion and ballots when voting closes with real turnout', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    // Nothing yet: a ballot is only worth something once the poll finishes.
    expect(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(0);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($owner, PointRule::PollCompleted))->toBe(10);

    foreach ($voters as $voter) {
        expect(pointsFor($voter, PointRule::BallotCompleted))->toBe(3);
    }
});

it('awards nothing when the only voter was the poll owner', function () {
    $owner = verifiedUser();
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, [$owner], $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($owner, PointRule::PollCompleted))->toBe(0)
        ->and(pointsFor($owner, PointRule::BallotCompleted))->toBe(0);
});

it('awards nothing for a cancelled poll', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]));

    expect(pointsFor($owner, PointRule::PollCompleted))->toBe(0)
        ->and(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(0);
});

it('does not award a voter twice for editing their ballot', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    // The first voter changes their mind, twice.
    $this->actingAs($voters[0])->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Beta']->id => 1, $options['Alpha']->id => 2],
    ]);
    $this->actingAs($voters[0])->post(route('poll.ballot.store', $poll), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(3)
        ->and(PointTransaction::where('rule', PointRule::BallotCompleted->value)->count())->toBe(3);
});

it('awards the early bonus only to the first five voters of a well-attended poll', function () {
    $owner = verifiedUser();
    $voters = collect(range(1, 7))->map(fn (): User => verifiedUser())->all();
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    foreach (array_slice($voters, 0, 5) as $early) {
        expect(pointsFor($early, PointRule::EarlyParticipationBonus))->toBe(1);
    }

    foreach (array_slice($voters, 5) as $late) {
        expect(pointsFor($late, PointRule::EarlyParticipationBonus))->toBe(0);
    }
});

it('withholds the early bonus from a poll that never reached five ballots', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($voters[0], PointRule::EarlyParticipationBonus))->toBe(0)
        ->and(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(3);
});

it('counts a ballot from before accounts were required without crediting anybody', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser()];
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    castBallots($poll, $voters, $options);

    $legacy = legacyGuestParticipantFor($poll);
    $ballot = $poll->ballots()->create(['participant_id' => $legacy->getKey(), 'submitted_at' => now()]);
    $ballot->preferences()->createMany([
        ['poll_option_id' => $options['Alpha']->id, 'rank' => 1],
        ['poll_option_id' => $options['Beta']->id, 'rank' => 2],
    ]);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    // Three ballots counted towards turnout; two accounts credited.
    expect($poll->ballots()->count())->toBe(3)
        ->and(PointTransaction::where('rule', PointRule::BallotCompleted->value)->count())->toBe(2);
});

/*
|--------------------------------------------------------------------------
| The winning option
|--------------------------------------------------------------------------
*/

it('awards the winning contributor once results are published', function () {
    $owner = verifiedUser();
    $contributor = verifiedUser();
    $voters = collect(range(1, 5))->map(fn (): User => verifiedUser())->all();

    $poll = Poll::factory()->forOwner($owner)->voting()->openToParticipants()->create();
    $participant = participantFor($poll, $contributor);

    $winner = PollOption::factory()->forPoll($poll)->withSubject('Gerês')
        ->submittedByParticipant($participant)->atPosition(1)->create();
    $loser = PollOption::factory()->forPoll($poll)->withSubject('Sintra')->atPosition(2)->create();

    foreach ($voters as $voter) {
        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'rankings' => [$winner->id => 1, $loser->id => 2],
        ])->assertSessionHasNoErrors();
    }

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($contributor, PointRule::WinningOption))->toBe(0);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::PublishResults->value,
    ]));

    expect(pointsFor($contributor, PointRule::WinningOption))->toBe(5);
});

it('withholds winning-option points below the ballot threshold', function () {
    $owner = verifiedUser();
    $contributor = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];

    $poll = Poll::factory()->forOwner($owner)->voting()->openToParticipants()->create();
    $participant = participantFor($poll, $contributor);

    $winner = PollOption::factory()->forPoll($poll)->withSubject('Gerês')
        ->submittedByParticipant($participant)->atPosition(1)->create();
    $loser = PollOption::factory()->forPoll($poll)->withSubject('Sintra')->atPosition(2)->create();

    foreach ($voters as $voter) {
        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'rankings' => [$winner->id => 1, $loser->id => 2],
        ]);
    }

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::PublishResults->value,
    ]));

    // Four ballots, one short of the five this rule requires.
    expect(pointsFor($contributor, PointRule::WinningOption))->toBe(0);
});

it('pays a tie less than an outright win, to every eligible contributor', function () {
    $owner = verifiedUser();
    $first = verifiedUser();
    $second = verifiedUser();
    $voters = collect(range(1, 6))->map(fn (): User => verifiedUser())->all();

    $poll = Poll::factory()->forOwner($owner)->approval(2)->voting()->openToParticipants()->create();

    $optionA = PollOption::factory()->forPoll($poll)->withSubject('Gerês')
        ->submittedByParticipant(participantFor($poll, $first))->atPosition(1)->create();
    $optionB = PollOption::factory()->forPoll($poll)->withSubject('Sintra')
        ->submittedByParticipant(participantFor($poll, $second))->atPosition(2)->create();

    // Everyone approves both, so the two options finish level.
    foreach ($voters as $voter) {
        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'selections' => [$optionA->id, $optionB->id],
        ])->assertSessionHasNoErrors();
    }

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::PublishResults->value,
    ]));

    expect(pointsFor($first, PointRule::TiedWinningOption))->toBe(3)
        ->and(pointsFor($second, PointRule::TiedWinningOption))->toBe(3)
        ->and(pointsFor($first, PointRule::WinningOption))->toBe(0);
});

it('awards the owner nothing for their own winning option', function () {
    $owner = verifiedUser();
    $voters = collect(range(1, 5))->map(fn (): User => verifiedUser())->all();
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta']);

    foreach ($voters as $voter) {
        $this->actingAs($voter)->post(route('poll.ballot.store', $poll), [
            'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
        ]);
    }

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::PublishResults->value,
    ]));

    expect(pointsFor($owner, PointRule::WinningOption))->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Reversals
|--------------------------------------------------------------------------
*/

it('reverses points with a negative entry rather than deleting the award', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Publish->value,
    ]));

    expect($owner->fresh()->points())->toBe(5);

    $reversed = app(ReversePollPoints::class)->handle($poll->fresh(), 'abuse');

    $award = PointTransaction::where('rule', PointRule::PollPublished->value)->whereNull('reversal_of_id')->sole();
    $reversal = PointTransaction::whereNotNull('reversal_of_id')->sole();

    expect($reversed)->toBe(1)
        ->and($owner->fresh()->points())->toBe(0)
        ->and(PointTransaction::count())->toBe(2)
        ->and($award->exists)->toBeTrue()
        ->and($reversal->points)->toBe(-5)
        ->and($reversal->reversal_of_id)->toBe($award->getKey())
        ->and($reversal->metadata['reason'])->toBe('abuse');
});

it('takes back the publication award when a poll is cancelled', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Publish->value,
    ]));

    expect($owner->fresh()->points())->toBe(5);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]));

    expect($owner->fresh()->points())->toBe(0)
        // Reversed, not deleted: both rows survive so the balance can be explained.
        ->and(PointTransaction::count())->toBe(2)
        ->and(PointTransaction::whereNotNull('reversal_of_id')->sole()->points)->toBe(-5);
});

it('takes back ballot and completion awards when a closed poll is cancelled', function () {
    $owner = verifiedUser();
    $voters = [verifiedUser(), verifiedUser(), verifiedUser()];

    // Manual publication on purpose. With automatic publication the reconciler
    // moves a closed poll straight to "results published" on the next request, and
    // the lifecycle does not allow cancelling from there — so this is the only
    // state in which a poll still holds ballot awards and can still be cancelled.
    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta'], ['publish_results_automatically' => false]);

    castBallots($poll, $voters, $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(pointsFor($owner, PointRule::PollCompleted))->toBe(10)
        ->and(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(3);

    // The lifecycle allows cancelling a closed poll, and by then the ballot awards
    // exist — so this is the case that genuinely needs reversing.
    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]));

    expect(pointsFor($owner, PointRule::PollCompleted))->toBe(0);

    foreach ($voters as $voter) {
        expect(pointsFor($voter, PointRule::BallotCompleted))->toBe(0);
    }
});

it('keeps achievements earned in a poll that was later cancelled', function () {
    $owner = verifiedUser();
    $voter = verifiedUser();

    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta'], ['publish_results_automatically' => false]);
    castBallots($poll, [$voter], $options);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(unlockedAchievement($voter, 'first_choice'))->toBeTrue();

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]));

    // The ballot award is reversed, because the poll no longer produced a result. The
    // achievement is not: they did cast their first ballot, and the decision to cancel
    // was the organiser's. Taking a badge off a voter for somebody else's
    // administrative act would punish the wrong person, and §5.7 already treats
    // unlocked achievements as durable records rather than current state.
    expect(pointsFor($voter, PointRule::BallotCompleted))->toBe(0)
        ->and(unlockedAchievement($voter, 'first_choice'))->toBeTrue()
        ->and(pointsFor($voter, PointRule::AchievementUnlocked))->toBe(5)
        ->and($voter->fresh()->points())->toBe(5);
});

it('cancels a poll that never earned anything without writing to the ledger', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Cancel->value,
    ]));

    expect(PointTransaction::count())->toBe(0);
});

it('does not reverse the same award twice', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->draft()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::Publish->value,
    ]));

    $reverse = app(ReversePollPoints::class);
    $poll = $poll->fresh();

    expect($reverse->handle($poll, 'abuse'))->toBe(1)
        ->and($reverse->handle($poll, 'abuse'))->toBe(0)
        ->and($owner->fresh()->points())->toBe(0)
        ->and(PointTransaction::count())->toBe(2);
});

/*
|--------------------------------------------------------------------------
| Commands
|--------------------------------------------------------------------------
*/

it('rebuilds a cached balance that drifted from the ledger', function () {
    $user = verifiedUser();
    app(AwardPoints::class)->handle($user, PointRule::ProfileCompleted);

    // Corrupt the cache behind the model's back.
    DB::table('users')->where('id', $user->getKey())->update(['points_balance' => 999]);

    $this->artisan('points:rebuild-balances')->assertSuccessful();

    expect($user->fresh()->points())->toBe(10);
});

it('reports drift without writing anything in a dry run', function () {
    $user = verifiedUser();
    app(AwardPoints::class)->handle($user, PointRule::ProfileCompleted);
    DB::table('users')->where('id', $user->getKey())->update(['points_balance' => 999]);

    $this->artisan('points:rebuild-balances --dry-run')->assertSuccessful();

    expect($user->fresh()->points())->toBe(999);
});

it('reports no drift when the cache already agrees with the ledger', function () {
    $user = verifiedUser();
    app(AwardPoints::class)->handle($user, PointRule::ProfileCompleted);

    $this->artisan('points:rebuild-balances')->assertSuccessful();

    expect($user->fresh()->points())->toBe(10);
});

it('backfills historical activity and is safe to run again', function () {
    $owner = verifiedUser(['locale' => 'en']);
    $voters = [verifiedUser(['locale' => 'en']), verifiedUser(['locale' => 'en']), verifiedUser(['locale' => 'en'])];

    // A finished poll written straight to the database, as though it predated the
    // points system: no lifecycle event ever fired for it.
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->create();
    $options = optionsFor($poll, ['Alpha', 'Beta']);

    foreach ($voters as $voter) {
        $ballot = $poll->ballots()->create([
            'participant_id' => participantFor($poll, $voter)->getKey(),
            'submitted_at' => now()->subDay(),
        ]);
        $ballot->preferences()->createMany([
            ['poll_option_id' => $options['Alpha']->id, 'rank' => 1],
            ['poll_option_id' => $options['Beta']->id, 'rank' => 2],
        ]);
    }

    expect(PointTransaction::count())->toBe(0);

    $this->artisan('points:backfill')->assertSuccessful();

    $afterFirstRun = PointTransaction::count();

    expect($afterFirstRun)->toBeGreaterThan(0)
        ->and(pointsFor($owner, PointRule::PollPublished))->toBe(5)
        ->and(pointsFor($owner, PointRule::PollCompleted))->toBe(10)
        ->and(pointsFor($voters[0], PointRule::BallotCompleted))->toBe(3)
        ->and(pointsFor($owner, PointRule::ProfileCompleted))->toBe(10);

    $this->artisan('points:backfill')->assertSuccessful();

    expect(PointTransaction::count())->toBe($afterFirstRun);
});

it('writes nothing during a backfill dry run', function () {
    $owner = verifiedUser(['locale' => 'en']);
    $poll = Poll::factory()->forOwner($owner)->resultsPublished()->create();
    optionsFor($poll, ['Alpha', 'Beta']);

    $this->artisan('points:backfill --dry-run')->assertSuccessful();

    expect(PointTransaction::count())->toBe(0)
        ->and($owner->fresh()->points())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| What must never earn points
|--------------------------------------------------------------------------
*/

it('awards nothing for registering, signing in, reading or changing preferences', function () {
    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'ana@example.test',
        'password' => 'a-much-better-secret',
        'password_confirmation' => 'a-much-better-secret',
    ]);

    $user = User::where('email', 'ana@example.test')->sole();

    expect($user->points())->toBe(0);

    $poll = Poll::factory()->publicVisibility()->collectingOptions()->create(['is_discoverable' => true]);

    $this->actingAs($user)->get(route('home'));
    $this->actingAs($user)->get(route('polls.public.index'));
    $this->actingAs($user)->get(route('poll.show', $poll));
    $this->actingAs($user)->get(route('docs.index'));
    $this->actingAs($user)->post(route('theme.update'), ['theme' => 'dark']);

    // An unverified account cannot complete its profile, so still nothing.
    expect($user->fresh()->points())->toBe(0)
        ->and(PointTransaction::count())->toBe(0);
});
