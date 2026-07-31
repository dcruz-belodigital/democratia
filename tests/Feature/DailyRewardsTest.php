<?php

declare(strict_types=1);

use App\Achievements\AchievementRegistry;
use App\Actions\DailyRewards\ClaimDailyReward;
use App\DailyRewards\DailyRewardState;
use App\DailyRewards\RewardSchedule;
use App\Enums\PointRule;
use App\Models\DailyRewardClaim;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;

/**
 * Points awarded specifically by the daily reward rule, ignoring the achievements a
 * claim may also unlock.
 */
function rewardPoints(User $user): int
{
    return (int) PointTransaction::query()
        ->whereBelongsTo($user)
        ->where('rule', PointRule::DailyReward->value)
        ->sum('points');
}

function achievementPoints(string $key): int
{
    return app(AchievementRegistry::class)->get($key)->points;
}

/*
|--------------------------------------------------------------------------
| The schedule
|--------------------------------------------------------------------------
*/

it('pays the published amount for every day of the cycle', function () {
    $schedule = app(RewardSchedule::class);

    expect($schedule->pointsFor(1))->toBe(1)
        ->and($schedule->pointsFor(4))->toBe(1)
        ->and($schedule->pointsFor(5))->toBe(5)
        ->and($schedule->pointsFor(6))->toBe(2)
        ->and($schedule->pointsFor(9))->toBe(2)
        ->and($schedule->pointsFor(10))->toBe(10)
        ->and($schedule->pointsFor(11))->toBe(3)
        ->and($schedule->pointsFor(29))->toBe(3)
        ->and($schedule->pointsFor(30))->toBe(30);
});

it('repeats the cycle after thirty days instead of growing without limit', function () {
    $schedule = app(RewardSchedule::class);

    // Day 31 pays like day 1, day 60 like day 30. This is the whole anti-inflation
    // mechanism: a long enough streak must never out-earn organising real polls.
    expect($schedule->pointsFor(31))->toBe($schedule->pointsFor(1))
        ->and($schedule->pointsFor(35))->toBe($schedule->pointsFor(5))
        ->and($schedule->pointsFor(60))->toBe($schedule->pointsFor(30))
        ->and($schedule->pointsFor(365))->toBeLessThanOrEqual(30);
});

it('treats day thirty as the milestone rather than the start of the next cycle', function () {
    $schedule = app(RewardSchedule::class);

    expect($schedule->cycleDay(30))->toBe(30)
        ->and($schedule->cycleDay(60))->toBe(30)
        ->and($schedule->cycleDay(31))->toBe(1);
});

it('caps a perfect month at a total that stays below organising polls', function () {
    $schedule = app(RewardSchedule::class);

    $month = collect(range(1, 30))->sum(fn (int $day): int => $schedule->pointsFor($day));

    expect($month)->toBe(114);
});

it('names a real next milestone rather than hinting at something better', function () {
    $schedule = app(RewardSchedule::class);

    expect($schedule->nextMilestone(1))->toBe(['day' => 5, 'points' => 5])
        ->and($schedule->nextMilestone(6))->toBe(['day' => 10, 'points' => 10])
        ->and($schedule->nextMilestone(11))->toBe(['day' => 30, 'points' => 30])
        // Past the end of a cycle, the next one is day 5 of the following cycle.
        ->and($schedule->nextMilestone(30))->toBe(['day' => 35, 'points' => 5]);
});

/*
|--------------------------------------------------------------------------
| Calendar days, not rolling windows
|--------------------------------------------------------------------------
*/

it('lets somebody claim again after midnight, not twenty-four hours later', function () {
    $user = User::factory()->create();
    $claim = app(ClaimDailyReward::class);
    $state = app(DailyRewardState::class);

    $lateNight = CarbonImmutable::parse('2026-07-20 23:50', $state->timezone());
    $justAfterMidnight = CarbonImmutable::parse('2026-07-21 00:10', $state->timezone());

    $claim->handle($user, $lateNight);
    $second = $claim->handle($user, $justAfterMidnight);

    // Twenty minutes apart, but two calendar days — which is what a calendar implies
    // and what a rolling 24-hour window would wrongly refuse.
    expect($second['already_claimed'])->toBeFalse()
        ->and($second['claim']->streak_day)->toBe(2)
        ->and(DailyRewardClaim::query()->whereBelongsTo($user)->count())->toBe(2);
});

it('refuses a second claim on the same calendar day', function () {
    $user = User::factory()->create();
    $claim = app(ClaimDailyReward::class);
    $state = app(DailyRewardState::class);

    $morning = CarbonImmutable::parse('2026-07-20 08:00', $state->timezone());
    $evening = CarbonImmutable::parse('2026-07-20 22:00', $state->timezone());

    $claim->handle($user, $morning);
    $second = $claim->handle($user, $evening);

    expect($second['already_claimed'])->toBeTrue()
        ->and(DailyRewardClaim::query()->whereBelongsTo($user)->count())->toBe(1)
        ->and(rewardPoints($user))->toBe(1);
});

it('restarts the streak after a missed day', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);

    claimOn($user, '2026-07-18', 1);
    claimOn($user, '2026-07-19', 2);
    // 20 July missed.

    $now = CarbonImmutable::parse('2026-07-21 10:00', $state->timezone());

    expect($state->nextStreakDay($user, $now))->toBe(1)
        ->and($state->currentStreak($user, $now))->toBe(0);
});

it('continues the streak when yesterday was claimed', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);

    claimOn($user, '2026-07-19', 4);
    claimOn($user, '2026-07-20', 5);

    $now = CarbonImmutable::parse('2026-07-21 10:00', $state->timezone());

    expect($state->nextStreakDay($user, $now))->toBe(6)
        ->and($state->currentStreak($user, $now))->toBe(5);
});

it('decides the day from the server, never from the client', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);

    $this->travelTo(CarbonImmutable::parse('2026-07-20 12:00', $state->timezone()));

    // A manipulated browser clock, timezone or streak changes nothing: none of these
    // are read from the request at all.
    $this->actingAs($user)->post(route('daily-reward.store'), [
        'date' => '2026-07-21',
        'timezone' => 'Pacific/Kiritimati',
        'streak_day' => 30,
        'points' => 999,
    ]);

    $claim = DailyRewardClaim::query()->whereBelongsTo($user)->sole();

    expect($claim->claim_date->toDateString())->toBe('2026-07-20')
        ->and($claim->streak_day)->toBe(1)
        ->and($claim->points)->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Claiming
|--------------------------------------------------------------------------
*/

it('keeps the claim off the dashboard entirely', function () {
    $user = User::factory()->create(['locale' => 'en']);

    // The claim lives in the sign-in prompt and on the rewards page. The dashboard is
    // for polls, and a reward panel there was one more thing between the reader and
    // what they came for.
    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee(__('daily_rewards.claim'))
        ->assertDontSee(route('daily-reward.store'), false);
});

it('is claimed only on request, never by signing in or loading a page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();
    $this->actingAs($user)->get(route('rewards.index'))->assertSuccessful();

    // Visiting pages must not pay anybody. The reward is an act, not a side effect.
    expect(DailyRewardClaim::query()->whereBelongsTo($user)->exists())->toBeFalse()
        ->and($user->fresh()->points())->toBe(0);
});

it('awards the points through the ledger', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'))->assertRedirect();

    $transaction = PointTransaction::query()
        ->whereBelongsTo($user)
        ->where('rule', PointRule::DailyReward->value)
        ->sole();

    expect($transaction->points)->toBe(1)
        // One point for the claim, plus the `first_claim` achievement it unlocks.
        ->and($user->fresh()->points())->toBe(1 + achievementPoints('first_claim'));
});

it('records the streak and cycle day on the claim as a snapshot', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);

    claimOn($user, CarbonImmutable::now($state->timezone())->subDay()->toDateString(), 9);

    $this->actingAs($user)->post(route('daily-reward.store'));

    $claim = DailyRewardClaim::query()->whereBelongsTo($user)->latest('claim_date')->first();

    // Day 10 pays 10. Stored, so a later change to the schedule cannot restate what
    // somebody was actually paid.
    expect($claim->streak_day)->toBe(10)
        ->and($claim->cycle_day)->toBe(10)
        ->and($claim->points)->toBe(10);
});

it('links the claim to the ledger entry that paid it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    $claim = DailyRewardClaim::query()->whereBelongsTo($user)->sole();

    expect($claim->point_transaction_id)->not->toBeNull()
        ->and(PointTransaction::find($claim->point_transaction_id)->rule)->toBe(PointRule::DailyReward);
});

it('writes one row and one ledger entry when the button is pressed twice', function () {
    $user = User::factory()->create();

    // Not relying on a disabled button: the unique index is what makes this safe.
    $this->actingAs($user)->post(route('daily-reward.store'));
    $this->actingAs($user)->post(route('daily-reward.store'));
    $this->actingAs($user)->post(route('daily-reward.store'));

    expect(DailyRewardClaim::query()->whereBelongsTo($user)->count())->toBe(1)
        ->and(PointTransaction::query()->whereBelongsTo($user)->where('rule', PointRule::DailyReward->value)->count())->toBe(1)
        ->and(rewardPoints($user))->toBe(1);
});

it('answers a repeat claim with information rather than an error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('daily-reward.store'))
        ->assertRedirect(route('dashboard'))
        // Already claimed is not a failure — the reader did nothing wrong.
        ->assertSessionHasNoErrors();
});

it('requires a signed-in account', function () {
    $this->post(route('daily-reward.store'))->assertRedirect(route('login'));

    expect(DailyRewardClaim::count())->toBe(0);
});

it('claims only for the account making the request', function () {
    $mine = User::factory()->create();
    $theirs = User::factory()->create();

    $this->actingAs($mine)->post(route('daily-reward.store'), ['user_id' => $theirs->getKey()]);

    // No identifier is read from the request, so there is nothing to tamper with.
    expect(DailyRewardClaim::query()->whereBelongsTo($mine)->count())->toBe(1)
        ->and(DailyRewardClaim::query()->whereBelongsTo($theirs)->count())->toBe(0)
        ->and($theirs->fresh()->points())->toBe(0);
});

it('accepts a claim only through a write method', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/daily-reward')->assertMethodNotAllowed();

    expect(DailyRewardClaim::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| What the reader is shown
|--------------------------------------------------------------------------
*/

it('offers the claim on the rewards page, and says what it is worth', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('daily_rewards.claim'))
        // A real, fixed, knowable amount — never a hint that something better might
        // happen. No spinning wheel, no loot box, no artificial scarcity.
        ->assertSee(trans_choice('daily_rewards.available', 1, ['count' => 1, 'day' => 1]), false);
});

it('shows the claim as taken once it has been, without pretending it is still open', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->post(route('daily-reward.store'));

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('daily_rewards.claimed_today'))
        ->assertDontSee(__('daily_rewards.claim'));
});

it('summarises the state the panel needs in one call', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);

    claimOn($user, CarbonImmutable::now($state->timezone())->subDay()->toDateString(), 4);

    $summary = $state->summarise($user);

    expect($summary['claimable'])->toBeTrue()
        ->and($summary['streak'])->toBe(4)
        ->and($summary['next_streak_day'])->toBe(5)
        ->and($summary['points'])->toBe(5)
        ->and($summary['next_milestone'])->toBe(['day' => 10, 'points' => 10]);
});

/*
|--------------------------------------------------------------------------
| Achievements earned by claiming
|--------------------------------------------------------------------------
*/

it('unlocks the first claim achievement on the first claim', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    expect(UserAchievement::query()->whereBelongsTo($user)
        ->where('achievement_key', 'first_claim')
        ->whereNotNull('unlocked_at')
        ->exists())->toBeTrue();
});

it('unlocks the five day streak achievement at five consecutive days', function () {
    $user = User::factory()->create();
    $state = app(DailyRewardState::class);
    $today = CarbonImmutable::now($state->timezone());

    foreach ([4, 3, 2, 1] as $offset) {
        claimOn($user, $today->subDays($offset)->toDateString(), 5 - $offset);
    }

    $this->actingAs($user)->post(route('daily-reward.store'));

    expect(UserAchievement::query()->whereBelongsTo($user)
        ->where('achievement_key', 'five_day_streak')
        ->whereNotNull('unlocked_at')
        ->exists())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| The rebuild command
|--------------------------------------------------------------------------
*/

it('corrects a streak that does not match the claim history', function () {
    $user = User::factory()->create();

    claimOn($user, '2026-07-18', 1);
    claimOn($user, '2026-07-19', 2);
    $wrong = claimOn($user, '2026-07-20', 9);

    $this->artisan('daily-rewards:rebuild-streaks')->assertSuccessful();

    expect($wrong->fresh()->streak_day)->toBe(3);
});

it('leaves the points as paid when correcting a streak', function () {
    $user = User::factory()->create();
    $claim = claimOn($user, '2026-07-20', 30);

    $paid = $claim->points;

    $this->artisan('daily-rewards:rebuild-streaks')->assertSuccessful();

    // The streak number was wrong; the payment was a fact at the time.
    expect($claim->fresh()->streak_day)->toBe(1)
        ->and($claim->fresh()->points)->toBe($paid);
});

it('restarts the recomputed streak across a gap', function () {
    $user = User::factory()->create();

    claimOn($user, '2026-07-18', 1);
    claimOn($user, '2026-07-19', 2);
    // 20 July missed.
    $after = claimOn($user, '2026-07-21', 3);

    $this->artisan('daily-rewards:rebuild-streaks')->assertSuccessful();

    expect($after->fresh()->streak_day)->toBe(1);
});

it('writes nothing on a dry run', function () {
    $user = User::factory()->create();
    $wrong = claimOn($user, '2026-07-20', 9);

    $this->artisan('daily-rewards:rebuild-streaks --dry-run')->assertSuccessful();

    expect($wrong->fresh()->streak_day)->toBe(9);
});

it('reports a history that is already correct without changing it', function () {
    $user = User::factory()->create();
    claimOn($user, '2026-07-18', 1);
    claimOn($user, '2026-07-19', 2);

    $this->artisan('daily-rewards:rebuild-streaks')->assertSuccessful();

    expect(DailyRewardClaim::query()->whereBelongsTo($user)->pluck('streak_day')->all())->toBe([1, 2]);
});

it('files the claim notification as read, alongside the achievement it unlocks', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->post(route('daily-reward.store'));

    $user = $user->fresh();

    /*
     * Two notifications are written inside the same request and the same second — the
     * `first_claim` unlock and the claim itself. Both were caused by the reader, so both
     * must be filed as read: an overlay the reader has already seen must never leave the
     * bell claiming there is something unseen.
     */
    expect($user->notifications()->count())->toBe(2)
        ->and($user->unreadNotifications()->count())->toBe(0);

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('notifications.daily_reward_claimed.title'))
        ->assertSee(__('notifications.achievement_unlocked.title'));
});
