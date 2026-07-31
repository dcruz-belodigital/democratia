<?php

declare(strict_types=1);

use App\Enums\PointRule;
use App\Enums\RankingPeriod;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\User;
use App\Queries\Rankings\RankingQuery;

/**
 * Gives an account a balance by writing the ledger directly, so a test can set up
 * an exact leaderboard without staging enough polls to earn every point.
 */
function withPoints(int $points, array $attributes = []): User
{
    $user = verifiedUser($attributes);

    PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => $points,
        'idempotency_key' => 'test:'.$user->getKey(),
    ]);

    $user->forceFill(['points_balance' => $points])->save();

    return $user->fresh();
}

/*
|--------------------------------------------------------------------------
| Public access
|--------------------------------------------------------------------------
*/

it('is readable without an account', function () {
    withPoints(30, ['name' => 'Ana Ferreira']);

    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee(__('rankings.heading'))
        ->assertSee('Ana Ferreira');
});

it('never renders an email address', function () {
    $user = withPoints(30, ['name' => 'Ana Ferreira', 'email' => 'ana@example.test']);

    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee('Ana Ferreira')
        ->assertDontSee('ana@example.test');

    // Also when signed in as somebody else, and when searching by name.
    $this->actingAs(verifiedUser())
        ->get(route('rankings.index', ['term' => 'Ana']))
        ->assertSuccessful()
        ->assertDontSee($user->email);
});

it('leaves out accounts that have earned nothing', function () {
    withPoints(30, ['name' => 'Ana Ferreira']);
    verifiedUser(['name' => 'Nobody Scored']);

    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee('Ana Ferreira')
        ->assertDontSee('Nobody Scored');
});

it('exposes no ledger metadata', function () {
    $user = withPoints(30);
    PointTransaction::whereBelongsTo($user)->update(['metadata' => ['reason' => 'administrative reversal']]);

    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertDontSee('administrative reversal');
});

/*
|--------------------------------------------------------------------------
| Opting out
|--------------------------------------------------------------------------
*/

it('hides an account that opted out', function () {
    withPoints(50, ['name' => 'Visible Person']);
    withPoints(40, ['name' => 'Hidden Person', 'show_in_rankings' => false]);

    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee('Visible Person')
        ->assertDontSee('Hidden Person');
});

it('does not leak a hidden account through search', function () {
    withPoints(40, ['name' => 'Hidden Person', 'show_in_rankings' => false]);

    $this->get(route('rankings.index', ['term' => 'Hidden']))
        ->assertSuccessful()
        ->assertDontSee('Hidden Person')
        ->assertSee(__('rankings.empty_search'));
});

it('does not leak a hidden account through a period filter or a page', function () {
    withPoints(40, ['name' => 'Hidden Person', 'show_in_rankings' => false]);

    foreach (RankingPeriod::cases() as $period) {
        $this->get(route('rankings.index', ['period' => $period->value]))
            ->assertSuccessful()
            ->assertDontSee('Hidden Person');
    }

    $this->get(route('rankings.index', ['page' => 2]))
        ->assertSuccessful()
        ->assertDontSee('Hidden Person');
});

it('still shows a hidden account its own standing privately', function () {
    withPoints(50, ['name' => 'Visible Person']);
    $hidden = withPoints(40, ['name' => 'Hidden Person', 'show_in_rankings' => false]);

    $this->actingAs($hidden)
        ->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee(__('rankings.your_standing'))
        // Second overall, counted against the public board rather than pretending
        // the people ahead do not exist.
        ->assertSee(__('rankings.rank_number', ['rank' => 2]))
        ->assertSee(__('rankings.you_are_hidden'));
});

it('keeps the points of an account that opted out', function () {
    $hidden = withPoints(40, ['show_in_rankings' => false]);

    expect($hidden->points())->toBe(40);
});

it('lets somebody leave and rejoin the leaderboard', function () {
    $user = withPoints(40, ['name' => 'Ana Ferreira']);

    // Asserted against the board itself rather than the page. Signed in, the
    // reader's own name is also in the header's account menu, which is correct and
    // says nothing about whether they are listed.
    $listedNames = fn (): array => collect(
        $this->get(route('rankings.index'))->viewData('entries')->items()
    )->map(fn ($entry): string => $entry->name)->all();

    expect($listedNames())->toContain('Ana Ferreira');

    $this->actingAs($user)->put(route('profile.privacy.update'), [])
        ->assertSessionHas('status', __('profile.privacy.saved'));

    expect($user->fresh()->appearsInRankings())->toBeFalse()
        ->and($listedNames())->not->toContain('Ana Ferreira');

    $this->actingAs($user)->put(route('profile.privacy.update'), ['show_in_rankings' => '1']);

    expect($user->fresh()->appearsInRankings())->toBeTrue()
        ->and($listedNames())->toContain('Ana Ferreira');
});

/*
|--------------------------------------------------------------------------
| Competition ranking
|--------------------------------------------------------------------------
*/

it('gives equal totals equal ranks and skips the position they consumed', function () {
    withPoints(50, ['name' => 'First Person']);
    withPoints(30, ['name' => 'Second Person']);
    withPoints(30, ['name' => 'Third Person']);
    withPoints(10, ['name' => 'Fourth Person']);

    $entries = app(RankingQuery::class)->paginate(RankingPeriod::AllTime);
    $ranks = collect($entries->items())->map(fn ($entry): int => $entry->rank)->all();

    // Competition ranking: the two level accounts share second, and the next one
    // is fourth rather than third.
    expect($ranks)->toBe([1, 2, 2, 4]);
});

it('marks a shared rank as tied', function () {
    withPoints(30, ['name' => 'Second Person']);
    withPoints(30, ['name' => 'Third Person']);
    withPoints(10, ['name' => 'Fourth Person']);

    $entries = collect(app(RankingQuery::class)->paginate(RankingPeriod::AllTime)->items());

    expect($entries[0]->sharesRank)->toBeTrue()
        ->and($entries[1]->sharesRank)->toBeTrue()
        ->and($entries[2]->sharesRank)->toBeFalse();
});

it('keeps ranks correct across a page boundary', function () {
    // 30 accounts on a 25-per-page board, all level, so every rank must be 1.
    foreach (range(1, 30) as $index) {
        withPoints(10, ['name' => 'Person '.$index]);
    }

    $query = app(RankingQuery::class);

    $firstPage = collect($query->paginate(RankingPeriod::AllTime)->items());

    $this->get(route('rankings.index', ['page' => 2]));

    expect($firstPage->pluck('rank')->unique()->all())->toBe([1]);

    // Page two of a fully tied board is still rank 1 — the rank is a property of
    // the score, not of the row's position on the page.
    $secondPage = collect(
        $this->withoutExceptionHandling()
            ->get(route('rankings.index', ['page' => 2]))
            ->viewData('entries')
            ->items()
    );

    expect($secondPage)->not->toBeEmpty()
        ->and($secondPage->pluck('rank')->unique()->all())->toBe([1]);
});

it('starts the second page at the rank the first page left off', function () {
    // 26 distinct scores, so page two holds exactly the 26th-ranked account.
    foreach (range(1, 26) as $index) {
        withPoints($index * 10, ['name' => 'Person '.$index]);
    }

    $secondPage = collect(
        $this->get(route('rankings.index', ['page' => 2]))->viewData('entries')->items()
    );

    expect($secondPage)->toHaveCount(1)
        ->and($secondPage->first()->rank)->toBe(26);
});

/*
|--------------------------------------------------------------------------
| Periods
|--------------------------------------------------------------------------
*/

/*
 * Signed in, and with somebody ahead on the board — the combination that reaches the
 * rank-counting query.
 *
 * Every period was already browsed by the test above, but as a visitor: nobody has a
 * standing, so `standingFor` never runs and the count over the grouped query is never
 * built. That is how a bounded period could 500 for every signed-in reader while the
 * suite stayed green.
 */
it('reports a signed-in reader their standing in every period', function (RankingPeriod $period) {
    withPoints(90, ['name' => 'Ahead Of You']);
    $viewer = withPoints(40, ['name' => 'Behind Them']);

    $this->actingAs($viewer)
        ->get(route('rankings.index', ['period' => $period->value]))
        ->assertSuccessful()
        ->assertSee(__('rankings.your_standing'))
        ->assertSee(__('rankings.rank_number', ['rank' => 2]));
})->with(fn (): array => array_map(
    fn (RankingPeriod $period): array => [$period],
    RankingPeriod::cases(),
));

it('counts a rank over a bounded period without tripping over the grouped query', function () {
    withPoints(90, ['name' => 'Ahead Of You']);
    $viewer = withPoints(40, ['name' => 'Behind Them']);

    // Straight at the query, so a failure here names the layer rather than the page.
    $standing = app(RankingQuery::class)->standingFor($viewer, RankingPeriod::ThisMonth);

    expect($standing)->not->toBeNull()
        ->and($standing->rank)->toBe(2)
        ->and($standing->points)->toBe(40);
});

it('counts only the transactions inside the chosen period', function () {
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => 10,
        'idempotency_key' => 'old',
        'created_at' => now()->subYears(2),
    ]);
    PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => 5,
        'idempotency_key' => 'recent',
        'created_at' => now(),
    ]);
    $user->forceFill(['points_balance' => 15])->save();

    $query = app(RankingQuery::class);

    $allTime = collect($query->paginate(RankingPeriod::AllTime)->items())->first();
    $thisMonth = collect($query->paginate(RankingPeriod::ThisMonth)->items())->first();

    expect($allTime->points)->toBe(15)
        ->and($thisMonth->points)->toBe(5);
});

it('leaves out an account with nothing inside the period', function () {
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => 10,
        'idempotency_key' => 'old',
        'created_at' => now()->subYears(2),
    ]);
    $user->forceFill(['points_balance' => 10])->save();

    $this->get(route('rankings.index', ['period' => 'month']))
        ->assertSuccessful()
        ->assertDontSee('Ana Ferreira');

    $this->get(route('rankings.index', ['period' => 'all']))
        ->assertSuccessful()
        ->assertSee('Ana Ferreira');
});

it('falls back to all time for an unrecognised period', function () {
    withPoints(30, ['name' => 'Ana Ferreira']);

    $this->get(route('rankings.index', ['period' => 'since-the-dawn-of-time']))
        ->assertSuccessful()
        ->assertSee('Ana Ferreira');
});

it('nets a reversal off the period total', function () {
    $user = verifiedUser(['name' => 'Ana Ferreira']);

    $award = PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => 10,
        'idempotency_key' => 'award',
    ]);
    PointTransaction::create([
        'user_id' => $user->getKey(),
        'rule' => PointRule::PollCompleted,
        'points' => -10,
        'idempotency_key' => 'reversal',
        'reversal_of_id' => $award->getKey(),
    ]);
    $user->forceFill(['points_balance' => 0])->save();

    // Net zero, so the account drops off the board entirely.
    $this->get(route('rankings.index', ['period' => 'month']))
        ->assertSuccessful()
        ->assertDontSee('Ana Ferreira');
});

/*
|--------------------------------------------------------------------------
| Search, paging and the reader's own row
|--------------------------------------------------------------------------
*/

it('searches by display name', function () {
    withPoints(50, ['name' => 'Ana Ferreira']);
    withPoints(40, ['name' => 'Rui Silva']);

    $this->get(route('rankings.index', ['term' => 'ferreira']))
        ->assertSuccessful()
        ->assertSee('Ana Ferreira')
        ->assertDontSee('Rui Silva');
});

it('paginates', function () {
    foreach (range(1, 30) as $index) {
        withPoints($index, ['name' => 'Person '.$index]);
    }

    $this->get(route('rankings.index'))->assertSuccessful()->assertSee('page=2', escape: false);
    $this->get(route('rankings.index', ['page' => 2]))->assertSuccessful();
});

it('marks the reader\'s own row', function () {
    $user = withPoints(50, ['name' => 'Ana Ferreira']);

    $this->actingAs($user)
        ->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee(__('rankings.table.you'));
});

it('offers no standing to a reader who has earned nothing', function () {
    withPoints(50);

    $this->actingAs(verifiedUser())
        ->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertDontSee(__('rankings.your_standing'));
});

it('shows a participation summary beside a row', function () {
    $user = withPoints(50, ['name' => 'Ana Ferreira']);
    $poll = Poll::factory()->forOwner($user)->collectingOptions()->create();
    [$voting, $options] = votingPoll(verifiedUser(), ['Alpha', 'Beta']);

    $this->actingAs($user)->post(route('poll.ballot.store', $voting), [
        'rankings' => [$options['Alpha']->id => 1, $options['Beta']->id => 2],
    ]);

    $entry = collect(app(RankingQuery::class)->paginate(RankingPeriod::AllTime)->items())->first();

    expect($entry->ballots)->toBe(1)
        ->and($entry->pollsCreated)->toBe(1);
});

it('does not count a draft as a poll run', function () {
    $user = withPoints(50);
    Poll::factory()->forOwner($user)->draft()->create();

    $entry = collect(app(RankingQuery::class)->paginate(RankingPeriod::AllTime)->items())->first();

    expect($entry->pollsCreated)->toBe(0);
});

it('links to the page that explains the points', function () {
    $this->get(route('rankings.index'))
        ->assertSuccessful()
        ->assertSee(route('docs.show', 'points'), escape: false);
});
