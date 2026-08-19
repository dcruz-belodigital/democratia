<?php

declare(strict_types=1);

use App\Achievements\AchievementDefinition;
use App\Achievements\AchievementRegistry;
use App\Actions\Achievements\EvaluateUserAchievements;
use App\Actions\Achievements\UnlockAchievement;
use App\Actions\Achievements\UpdateAchievementProgress;
use App\Actions\Points\AwardPoints;
use App\Enums\AchievementCategory;
use App\Enums\PointRule;
use App\Enums\PollTransition;
use App\Models\PointTransaction;
use App\Models\Poll;
use App\Models\User;
use App\Models\UserAchievement;
use App\Notifications\AchievementUnlockedNotification;
use App\Queries\Achievements\AchievementProgressQuery;
use App\Support\FlashNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function achievement(string $key, array $overrides = []): AchievementDefinition
{
    return new AchievementDefinition(...array_merge([
        'key' => $key,
        'category' => AchievementCategory::Voting,
        'icon' => 'star',
        'points' => 5,
    ], $overrides));
}

function registryOf(AchievementDefinition ...$definitions): AchievementRegistry
{
    return new AchievementRegistry($definitions);
}

function unlock(User $user, AchievementDefinition $definition, AchievementRegistry $registry, bool $notify = true): ?UserAchievement
{
    return new UnlockAchievement(
        $registry,
        app(AwardPoints::class),
        app(FlashNotifications::class),
    )->handle($user, $definition, $notify);
}

function progressFor(User $user, string $key): ?UserAchievement
{
    return UserAchievement::query()->whereBelongsTo($user)->where('achievement_key', $key)->first();
}

/*
|--------------------------------------------------------------------------
| The definition graph
|--------------------------------------------------------------------------
*/

it('ships a catalogue whose prerequisites all exist and form no cycle', function () {
    // The real catalogue, validated the same way the application validates it. This is
    // the test that fails if somebody adds an achievement with a bad prerequisite.
    $registry = app(AchievementRegistry::class);

    expect($registry->all())->not->toBeEmpty();

    $keys = $registry->all()->keys()->all();

    foreach ($registry->all() as $definition) {
        foreach ($definition->prerequisites as $prerequisite) {
            expect($prerequisite)->toBeIn($keys);
        }
    }
});

it('rejects a prerequisite that names an achievement which does not exist', function () {
    $registry = registryOf(achievement('second', ['prerequisites' => ['missing']]));

    expect(fn () => $registry->all())
        ->toThrow(RuntimeException::class, 'requires unknown achievement [missing]');
});

it('rejects a direct cycle between two achievements', function () {
    $registry = registryOf(
        achievement('a', ['prerequisites' => ['b']]),
        achievement('b', ['prerequisites' => ['a']]),
    );

    expect(fn () => $registry->all())->toThrow(RuntimeException::class, 'form a cycle');
});

it('rejects a longer cycle and names the path through it', function () {
    $registry = registryOf(
        achievement('a', ['prerequisites' => ['c']]),
        achievement('b', ['prerequisites' => ['a']]),
        achievement('c', ['prerequisites' => ['b']]),
    );

    expect(fn () => $registry->all())->toThrow(RuntimeException::class, 'a → c → b → a');
});

it('rejects an achievement that requires itself', function () {
    $registry = registryOf(achievement('a', ['prerequisites' => ['a']]));

    expect(fn () => $registry->all())->toThrow(RuntimeException::class, 'form a cycle');
});

it('accepts a diamond, because sharing a prerequisite is not a cycle', function () {
    $registry = registryOf(
        achievement('root'),
        achievement('left', ['prerequisites' => ['root']]),
        achievement('right', ['prerequisites' => ['root']]),
        achievement('join', ['prerequisites' => ['left', 'right']]),
    );

    expect($registry->all())->toHaveCount(4);
});

it('reports roots and dependents so the tree can be drawn', function () {
    $registry = registryOf(
        achievement('root'),
        achievement('child', ['prerequisites' => ['root'], 'sortOrder' => 10]),
        achievement('other', ['prerequisites' => ['root'], 'sortOrder' => 20]),
    );

    expect($registry->roots()->pluck('key')->all())->toBe(['root'])
        ->and($registry->dependents('root')->pluck('key')->all())->toBe(['child', 'other'])
        ->and($registry->dependents('child'))->toBeEmpty();
});

it('keeps an inactive achievement readable but out of the active set', function () {
    $registry = registryOf(achievement('live'), achievement('retired', ['isActive' => false]));

    expect($registry->all())->toHaveCount(2)
        ->and($registry->active()->keys()->all())->toBe(['live'])
        ->and($registry->find('retired'))->not->toBeNull();
});

it('groups achievements by category in the enum order, not the declaration order', function () {
    $registry = app(AchievementRegistry::class);

    $order = $registry->byCategory()->keys()->all();
    $expected = array_values(array_filter(
        array_map(fn (AchievementCategory $c): string => $c->value, AchievementCategory::ordered()),
        fn (string $value): bool => in_array($value, $order, true),
    ));

    expect($order)->toBe($expected);
});

/*
|--------------------------------------------------------------------------
| Unlocking
|--------------------------------------------------------------------------
*/

it('awards the achievement points through the ledger, never by touching the balance', function () {
    $user = User::factory()->create();
    $definition = achievement('solo', ['points' => 25]);

    unlock($user, $definition, registryOf($definition));

    $transaction = PointTransaction::query()->whereBelongsTo($user)->sole();

    expect($transaction->rule)->toBe(PointRule::AchievementUnlocked)
        ->and($transaction->points)->toBe(25)
        ->and($user->fresh()->points())->toBe(25);
});

it('unlocks once however many times it is asked to', function () {
    $user = User::factory()->create();
    $definition = achievement('solo', ['points' => 5]);
    $registry = registryOf($definition);

    unlock($user, $definition, $registry);
    unlock($user, $definition, $registry);
    unlock($user, $definition, $registry);

    expect(UserAchievement::query()->whereBelongsTo($user)->count())->toBe(1)
        ->and(PointTransaction::query()->whereBelongsTo($user)->count())->toBe(1)
        ->and($user->fresh()->points())->toBe(5);
});

it('refuses to unlock while a prerequisite is missing, then allows it once met', function () {
    $user = User::factory()->create();
    $first = achievement('first');
    $second = achievement('second', ['prerequisites' => ['first']]);
    $registry = registryOf($first, $second);

    expect(unlock($user, $second, $registry))->toBeNull()
        ->and(progressFor($user, 'second'))->toBeNull();

    unlock($user, $first, $registry);

    expect(unlock($user, $second, $registry))->not->toBeNull()
        ->and($user->fresh()->points())->toBe(10);
});

it('will not unlock a retired achievement', function () {
    $user = User::factory()->create();
    $definition = achievement('retired', ['isActive' => false]);

    expect(unlock($user, $definition, registryOf($definition)))->toBeNull()
        ->and(PointTransaction::query()->whereBelongsTo($user)->exists())->toBeFalse();
});

it('records which ledger entry paid for the achievement', function () {
    $user = User::factory()->create();
    $definition = achievement('solo');

    $record = unlock($user, $definition, registryOf($definition));

    expect($record->point_transaction_id)->not->toBeNull()
        ->and(PointTransaction::find($record->point_transaction_id)->rule)
        ->toBe(PointRule::AchievementUnlocked);
});

it('notifies on unlock, and stays silent when told to', function () {
    Notification::fake();

    $user = User::factory()->create();
    $announced = achievement('announced');
    $quiet = achievement('quiet');

    unlock($user, $announced, registryOf($announced));
    unlock($user, $quiet, registryOf($quiet), notify: false);

    Notification::assertSentTo($user, AchievementUnlockedNotification::class, function ($notification) use ($user) {
        $payload = $notification->toArray($user);

        // Key plus parameters, never rendered text: the sentence is built at read time
        // so it follows a later change of language.
        return $payload['key'] === 'notifications.achievement_unlocked'
            && $payload['achievement_key'] === 'announced'
            && $payload['params']['points'] === 5;
    });
    Notification::assertSentTimes(AchievementUnlockedNotification::class, 1);
});

/*
|--------------------------------------------------------------------------
| Progress
|--------------------------------------------------------------------------
*/

it('sets progress rather than incrementing it, so repeated events do not inflate it', function () {
    $user = User::factory()->create();
    $definition = achievement('ten', ['target' => 10]);
    $update = new UpdateAchievementProgress(new UnlockAchievement(
        registryOf($definition),
        app(AwardPoints::class),
        app(FlashNotifications::class),
    ));

    $update->handle($user, $definition, 3);
    $update->handle($user, $definition, 3);
    $update->handle($user, $definition, 3);

    expect(progressFor($user, 'ten')->progress)->toBe(3);
});

it('never lets progress go backwards', function () {
    $user = User::factory()->create();
    $definition = achievement('ten', ['target' => 10]);
    $registry = registryOf($definition);
    $update = new UpdateAchievementProgress(new UnlockAchievement(
        $registry,
        app(AwardPoints::class),
        app(FlashNotifications::class),
    ));

    $update->handle($user, $definition, 7);
    // A recount coming back lower — a cancelled poll, an invalidated ballot — must not
    // erase visible progress towards something somebody is working on.
    $update->handle($user, $definition, 2);

    expect(progressFor($user, 'ten')->progress)->toBe(7);
});

it('clamps progress to the target and unlocks on reaching it', function () {
    $user = User::factory()->create();
    $definition = achievement('ten', ['target' => 10, 'points' => 30]);
    $update = new UpdateAchievementProgress(new UnlockAchievement(
        registryOf($definition),
        app(AwardPoints::class),
        app(FlashNotifications::class),
    ));

    $update->handle($user, $definition, 40);

    $record = progressFor($user, 'ten');

    expect($record->progress)->toBe(10)
        ->and($record->unlocked_at)->not->toBeNull()
        ->and($user->fresh()->points())->toBe(30);
});

/*
|--------------------------------------------------------------------------
| Evaluation against real activity
|--------------------------------------------------------------------------
*/

it('unlocks the welcome achievement when the profile is completed', function () {
    $user = User::factory()->unverified()->create(['locale' => 'en']);

    $this->actingAs($user)->get(URL::signedRoute('verification.verify', [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]));

    expect(progressFor($user, 'welcome')?->unlocked_at)->not->toBeNull();
});

it('unlocks the first ballot achievement when a poll the account voted in closes', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();

    [$poll, $options] = votingPoll($owner, ['Alpha', 'Beta'], ['publish_results_automatically' => false]);
    castBallots($poll, [$voter], $options);

    expect(progressFor($voter, 'first_choice')?->unlocked_at)->toBeNull();

    $this->actingAs($owner)->post(route('polls.transitions.store', [
        'poll' => $poll,
        'transition' => PollTransition::CloseVoting->value,
    ]));

    expect(progressFor($voter, 'first_choice')?->unlocked_at)->not->toBeNull();
});

it('does not unlock the organiser achievement for a poll that never completed', function () {
    $owner = User::factory()->create();
    Poll::factory()->forOwner($owner)->draft()->create();

    app(EvaluateUserAchievements::class)->handle($owner, EvaluateUserAchievements::POLL_KEYS);

    expect(progressFor($owner, 'first_poll')?->unlocked_at)->toBeNull();
});

it('evaluates only the achievements it is asked about', function () {
    $user = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    app(EvaluateUserAchievements::class)->handle($user, EvaluateUserAchievements::PROFILE_KEYS);

    // The profile group was evaluated; the ballot group was not touched at all.
    expect(progressFor($user, 'welcome'))->not->toBeNull()
        ->and(progressFor($user, 'first_choice'))->toBeNull();
});

it('is idempotent when the same evaluation runs repeatedly', function () {
    $user = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);
    $evaluate = app(EvaluateUserAchievements::class);

    $evaluate->handle($user, EvaluateUserAchievements::PROFILE_KEYS);
    $evaluate->handle($user, EvaluateUserAchievements::PROFILE_KEYS);
    $evaluate->handle($user, EvaluateUserAchievements::PROFILE_KEYS);

    expect(UserAchievement::query()->whereBelongsTo($user)->count())->toBe(1)
        ->and(PointTransaction::query()->whereBelongsTo($user)
            ->where('rule', PointRule::AchievementUnlocked->value)->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| The page
|--------------------------------------------------------------------------
*/

it('requires a signed-in account to view achievements', function () {
    $this->get(route('rewards.index'))->assertRedirect(route('login'));
});

it('sends the old achievements address to the achievements section', function () {
    $user = User::factory()->create();

    // Kept as a redirect rather than removed: the documentation and older notifications
    // both link here, and they should still land on the achievements.
    $this->actingAs($user)->get(route('achievements.index'))
        ->assertRedirect(route('rewards.index').'#achievements');
});

it('shows every active achievement with its state', function () {
    $user = User::factory()->create();
    $definition = app(AchievementRegistry::class)->get('welcome');

    $response = $this->actingAs($user)->get(route('rewards.index'));

    $response->assertSuccessful()
        ->assertSee($definition->name())
        // Locked and available states are named in words, never colour alone.
        ->assertSee(__('achievements.states.available'));
});

it('shows an unlocked achievement as unlocked, with its date', function () {
    $user = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);
    app(EvaluateUserAchievements::class)->handle($user, EvaluateUserAchievements::PROFILE_KEYS);

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('achievements.states.unlocked'));
});

it('conceals a hidden achievement until it is earned', function () {
    $user = User::factory()->create();
    $hidden = app(AchievementRegistry::class)->all()
        ->first(fn (AchievementDefinition $definition): bool => $definition->isHidden);

    expect($hidden)->not->toBeNull();

    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(__('achievements.hidden.name'))
        ->assertDontSee($hidden->name());
});

it('shows one account its own achievements and never another account\'s', function () {
    $mine = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);
    $theirs = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    app(EvaluateUserAchievements::class)->handle($theirs, EvaluateUserAchievements::PROFILE_KEYS);

    // The other account has unlocked `welcome`; mine has not. The page must reflect me.
    $query = app(AchievementProgressQuery::class);
    $summary = $query->summarise($query->for($mine));

    expect($summary['unlocked'])->toBe(0);
});

it('summarises progress for the reader', function () {
    $user = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);
    app(EvaluateUserAchievements::class)->handle($user, EvaluateUserAchievements::PROFILE_KEYS);

    $query = app(AchievementProgressQuery::class);
    $summary = $query->summarise($query->for($user));

    expect($summary['unlocked'])->toBe(1)
        ->and($summary['total'])->toBeGreaterThan(1)
        ->and($summary['points'])->toBe(5);
});

/*
|--------------------------------------------------------------------------
| The backfill command
|--------------------------------------------------------------------------
*/

it('backfills achievements for existing accounts without announcing them', function () {
    Notification::fake();

    $user = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    $this->artisan('achievements:evaluate')->assertSuccessful();

    expect(progressFor($user, 'welcome')?->unlocked_at)->not->toBeNull();

    // A person who has been here for months must not receive a dozen notifications at
    // once because a backfill ran.
    Notification::assertNothingSent();
});

it('writes nothing on a dry run', function () {
    User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    $this->artisan('achievements:evaluate --dry-run')->assertSuccessful();

    expect(UserAchievement::query()->whereNotNull('unlocked_at')->count())->toBe(0);
});

it('can be limited to one account', function () {
    $named = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);
    $other = User::factory()->create(['locale' => 'en', 'email_verified_at' => now()]);

    $this->artisan("achievements:evaluate --user={$named->email}")->assertSuccessful();

    expect(progressFor($named, 'welcome')?->unlocked_at)->not->toBeNull()
        ->and(progressFor($other, 'welcome'))->toBeNull();
});

it('stops on an unknown achievement key rather than evaluating everything', function () {
    $this->artisan('achievements:evaluate --only=not-a-real-achievement')->assertFailed();
});

/*
|--------------------------------------------------------------------------
| The documentation stays true
|--------------------------------------------------------------------------
*/

it('documents every achievement, with the points it actually pays', function (string $locale) {
    // Matched by slug, not by the ordering prefix: renumbering the manual is not a
    // change to what it says about achievements.
    $path = collect(glob(resource_path("markdown/documentation/{$locale}/*-achievements.md")))->first();

    expect($path)->not->toBeNull()->toBeReadableFile();

    $contents = file_get_contents($path);
    $registry = app(AchievementRegistry::class);

    app()->setLocale($locale);

    foreach ($registry->all() as $definition) {
        // A hidden achievement is documented as existing, not by name — the page must
        // not spoil what the interface conceals.
        if (! $definition->isHidden) {
            expect($contents)->toContain($definition->name());
        }

        /*
         * The value is what somebody will check against their balance, so a stale
         * number here is worse than no number. Asserting the exact table cell keeps the
         * page honest: change a point value in the catalogue and this fails until the
         * documentation is updated to match.
         */
        $cell = $definition->target > 1
            ? "| {$definition->points} | {$definition->target} |"
            : "| {$definition->points} | — |";

        expect($contents)->toContain($cell);
    }
})->with(['en', 'pt-PT']);

it('names every achievement in both languages', function () {
    $registry = app(AchievementRegistry::class);

    foreach (['en', 'pt-PT'] as $locale) {
        foreach ($registry->all() as $definition) {
            $name = trans('achievements.items.'.$definition->key.'.name', [], $locale);
            $description = trans('achievements.items.'.$definition->key.'.description', [], $locale);

            expect($name)->not->toContain('achievements.items')
                ->and($description)->not->toContain('achievements.items');
        }

        expect(trans('achievements.hidden.name', [], $locale))->not->toContain('achievements.');
    }
});

it('reaches the achievements documentation from the achievements page', function () {
    $user = User::factory()->create();

    // The page links to this slug, so the page must exist.
    $this->actingAs($user)->get(route('rewards.index'))
        ->assertSuccessful()
        ->assertSee(route('docs.show', 'achievements'), false);

    $this->get(route('docs.show', 'achievements'))->assertSuccessful();
});
