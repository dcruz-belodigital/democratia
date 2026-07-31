<?php

declare(strict_types=1);

use App\Achievements\AchievementRegistry;
use App\Actions\Achievements\EvaluateUserAchievements;
use App\Actions\Points\AwardPoints;
use App\Actions\Points\ReversePointTransaction;
use App\DailyRewards\DailyRewardState;
use App\Enums\PointRule;
use App\Listeners\PromptDailyRewardOnSignIn;
use App\Models\DailyRewardClaim;
use App\Models\Poll;
use App\Models\User;
use App\Queries\Achievements\AchievementProgressQuery;
use App\Queries\DailyRewards\ClaimHistory;
use App\Queries\Points\PointsBySource;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;

/*
|--------------------------------------------------------------------------
| The page
|--------------------------------------------------------------------------
*/

it('requires a signed-in account', function () {
    $this->get(route('rewards.index'))->assertRedirect(route('login'));
});

it('shows the balance, the reward, the streaks and the achievements on one page', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('rewards.balance'))
        ->assertSee(__('daily_rewards.heading'))
        ->assertSee(__('rewards.history.heading'))
        ->assertSee(__('achievements.heading'));
});

it('draws the achievement graph as a nested list rather than a canvas', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $html = $this->actingAs($user)->get(route('rewards.index'))->getContent();

    // The hierarchy has to be real markup: a canvas would put the whole graph out of
    // reach of a screen reader.
    expect($html)->toContain('achievement-tree')
        ->and($html)->not->toContain('<canvas')
        ->and(substr_count($html, '<ul>'))->toBeGreaterThan(1);
});

it('gives every tile an accessible name stating what it is and where it stands', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $definition = app(AchievementRegistry::class)->get('first_choice');

    $html = $this->actingAs($user)->get(route('rewards.index'))->getContent();

    // Name plus state, because the frame and the fill mean nothing to a screen reader.
    expect($html)->toContain($definition->name().' — '.__('achievements.states.available'));
});

it('marks every tile with its state and tier for the frame, not colour alone', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $html = $this->actingAs($user)->get(route('rewards.index'))->getContent();

    expect($html)->toContain('data-state="available"')
        ->toContain('data-tier="plain"')
        // A cumulative achievement is framed differently from a one-off.
        ->toContain('data-tier="milestone"')
        // And the hidden one differently again.
        ->toContain('data-tier="special"');
});

it('still conceals the hidden achievement in the tree', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $hidden = app(AchievementRegistry::class)->all()
        ->first(fn ($definition): bool => $definition->isHidden);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertDontSee($hidden->name());
});

it('shows one account only its own totals', function () {
    $mine = User::factory()->create(['locale' => 'en']);
    $theirs = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    app(EvaluateUserAchievements::class)->handle($theirs, EvaluateUserAchievements::PROFILE_KEYS);

    $summary = app(AchievementProgressQuery::class);

    // Their unlock must not reach my page: the totals are read for the signed-in
    // account and there is no identifier in the route to point elsewhere.
    expect($summary->summarise($summary->for($mine))['unlocked'])->toBe(0)
        ->and($summary->summarise($summary->for($theirs))['unlocked'])->toBe(1);

    $this->actingAs($mine)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee('data-state="available"', false);
});

/*
|--------------------------------------------------------------------------
| Where the points came from
|--------------------------------------------------------------------------
*/

it('breaks the balance down by rule, and the rows add up to it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    $breakdown = app(PointsBySource::class)->for($user->fresh());

    expect($breakdown['total'])->toBe($user->fresh()->points())
        ->and($breakdown['sources']->pluck('rule')->all())
        ->toContain(PointRule::DailyReward, PointRule::AchievementUnlocked);
});

it('leaves out rules that have never paid this account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    $rules = app(PointsBySource::class)->for($user->fresh())['sources']->pluck('rule')->all();

    expect($rules)->not->toContain(PointRule::PollCompleted);
});

it('counts a reversed award towards nothing rather than hiding it', function () {
    $user = User::factory()->create();

    $award = app(AwardPoints::class)
        ->handle($user, PointRule::PollPublished, Poll::factory()->forOwner($user)->create());

    app(ReversePointTransaction::class)->handle($award);

    $breakdown = app(PointsBySource::class)->for($user->fresh());
    $row = $breakdown['sources']->firstWhere('rule', PointRule::PollPublished);

    // Still listed, at zero: a rule that gave and took back has contributed nothing,
    // and the rows must still sum to the balance.
    expect($row['points'])->toBe(0)
        ->and($breakdown['total'])->toBe($user->fresh()->points());
});

/*
|--------------------------------------------------------------------------
| Streak history
|--------------------------------------------------------------------------
*/

it('groups claims into runs of consecutive days', function () {
    $user = User::factory()->create();

    foreach (['2026-07-10', '2026-07-11', '2026-07-12', '2026-07-20', '2026-07-21'] as $index => $date) {
        claimOn($user, $date, $index < 3 ? $index + 1 : $index - 2);
    }

    $history = app(ClaimHistory::class)->for($user, CarbonImmutable::parse('2026-07-25'));

    // Newest run first, and each run is described by its span rather than its dates.
    expect($history['runs'])->toHaveCount(2)
        ->and($history['runs'][0]['days'])->toBe(2)
        ->and($history['runs'][0]['from']->toDateString())->toBe('2026-07-20')
        ->and($history['runs'][1]['days'])->toBe(3)
        ->and($history['total_claims'])->toBe(5);
});

it('marks a run as current while it can still be continued', function () {
    $user = User::factory()->create();
    $today = CarbonImmutable::parse('2026-07-25')->startOfDay();

    claimOn($user, $today->subDay()->toDateString(), 1);

    $history = app(ClaimHistory::class)->for($user, $today);

    // Claimed yesterday and not yet today: the streak is not broken until today ends,
    // so telling somebody at 9am that it is over would be wrong.
    expect($history['runs'][0]['current'])->toBeTrue();
});

it('does not mark a broken run as current', function () {
    $user = User::factory()->create();
    $today = CarbonImmutable::parse('2026-07-25')->startOfDay();

    claimOn($user, $today->subDays(4)->toDateString(), 1);

    expect(app(ClaimHistory::class)->for($user, $today)['runs'][0]['current'])->toBeFalse();
});

it('says how many older runs it left out', function () {
    $user = User::factory()->create();

    // Fifteen separate runs, two days apart so none of them join up.
    for ($i = 0; $i < 15; $i++) {
        claimOn($user, CarbonImmutable::parse('2026-01-01')->addDays($i * 3)->toDateString(), 1);
    }

    $history = app(ClaimHistory::class)->for($user, CarbonImmutable::parse('2026-07-25'));

    // Silently truncating would read as "this is everything".
    expect($history['runs'])->toHaveCount(12)
        ->and($history['older_runs'])->toBe(3);
});

it('shows an empty history plainly', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('rewards.history.empty'));
});

it('states which timezone decides the day', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('rewards.history.timezone', ['timezone' => app(DailyRewardState::class)->timezone()]));
});

/*
|--------------------------------------------------------------------------
| The sign-in prompt
|--------------------------------------------------------------------------
*/

it('offers the reward on the first page after signing in', function () {
    $user = User::factory()->create(['locale' => 'en', 'password' => bcrypt('password-of-mine')]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password-of-mine'])
        ->assertRedirect();

    $this->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('daily_rewards.prompt.title'));
});

it('never claims the reward by signing in', function () {
    $user = User::factory()->create(['password' => bcrypt('password-of-mine')]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password-of-mine']);
    $this->get(route('dashboard'))->assertSuccessful();

    // The prompt offers; only the button pays. Signing in must never award anything.
    expect(DailyRewardClaim::query()->whereBelongsTo($user)->exists())->toBeFalse()
        ->and($user->fresh()->points())->toBe(0);
});

it('offers the reward once and not on every page afterwards', function () {
    $user = User::factory()->create(['locale' => 'en', 'password' => bcrypt('password-of-mine')]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password-of-mine']);

    $this->get(route('dashboard'))->assertSee(__('daily_rewards.prompt.title'));

    // Read once and removed, so the second page is not interrupted again.
    $this->get(route('dashboard'))->assertDontSee(__('daily_rewards.prompt.title'));
});

it('does not offer a reward that has already been claimed today', function () {
    $user = User::factory()->create(['locale' => 'en', 'password' => bcrypt('password-of-mine')]);

    $this->actingAs($user)->post(route('daily-reward.store'));
    $this->post(route('logout'));

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password-of-mine']);

    $this->get(route('dashboard'))
        ->assertSuccessful()
        ->assertDontSee(__('daily_rewards.prompt.title'));
});

it('does not flag the session at all when today is already claimed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('daily-reward.store'));

    app(PromptDailyRewardOnSignIn::class)->handle(new Login('web', $user->fresh(), false));

    expect(session()->has(PromptDailyRewardOnSignIn::SESSION_KEY))->toBeFalse();
});

it('claims from the prompt through the ordinary write route', function () {
    $user = User::factory()->create(['locale' => 'en', 'password' => bcrypt('password-of-mine')]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password-of-mine']);

    $this->get(route('dashboard'))
        ->assertSuccessful()
        // The only claim control in the prompt is a POST form to the same endpoint the
        // dashboard uses. There is no second path that could bypass its guards.
        ->assertSee(route('daily-reward.store'), false);

    $this->post(route('daily-reward.store'));

    expect($user->fresh()->points())->toBeGreaterThan(0);
});
