<?php

declare(strict_types=1);
use Symfony\Component\Finder\Finder;

arch('the whole application uses strict types and no debugging helpers')
    ->expect('App')
    ->toUseStrictTypes()
    ->not->toUse(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit', 'error_log']);

arch('enums stay in the enum namespace and are backed')
    ->expect('App\Enums')
    ->toBeEnums()
    ->toBeStringBackedEnums();

arch('models are models')
    ->expect('App\Models')
    ->toBeClasses()
    ->toExtend('Illuminate\Database\Eloquent\Model')
    ->ignoring('App\Models\User');

arch('models never reach into the HTTP layer or render anything')
    ->expect('App\Models')
    ->not->toUse([
        'App\Http',
        'Illuminate\Http\Request',
        'Illuminate\Support\Facades\View',
        'Illuminate\Support\Facades\Redirect',
        'Illuminate\Support\Facades\Notification',
        'Illuminate\Support\Facades\Mail',
    ]);

arch('the domain layer never touches HTTP requests, responses or views')
    ->expect(['App\Actions', 'App\Scoring', 'App\Queries', 'App\Data'])
    ->not->toUse([
        'Illuminate\Http\Request',
        'Illuminate\Http\RedirectResponse',
        'Illuminate\View\View',
        'Illuminate\Support\Facades\View',
        'App\Http',
    ]);

arch('scoring is pure: no database, no Eloquent, no framework state')
    ->expect('App\Scoring')
    ->not->toUse([
        'App\Models',
        'Illuminate\Database',
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\Auth',
    ]);

arch('controllers depend on the scoring contract, never on a concrete scorer')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'App\Scoring\BordaCountScorer',
        'App\Scoring\ApprovalScorer',
        'App\Scoring\ScoreboardBuilder',
    ]);

arch('controllers are suffixed and hold no inheritance')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    ->toExtendNothing();

arch('controllers stay thin: no direct database access')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Query\Builder']);

arch('actions are actions')
    ->expect('App\Actions')
    ->toBeClasses();

arch('form requests live in the requests namespace and extend FormRequest')
    ->expect('App\Http\Requests')
    ->toExtend('Illuminate\Foundation\Http\FormRequest');

arch('policies are suffixed and stay in the policies namespace')
    ->expect('App\Policies')
    ->toHaveSuffix('Policy')
    ->toBeClasses();

arch('notifications are notifications')
    ->expect('App\Notifications')
    ->toExtend('Illuminate\Notifications\Notification');

/*
 * Poll notifications are queued so a slow mail server never delays a response.
 *
 * The two exceptions are deliberate and cannot be queued: an achievement unlock and a
 * daily reward are caused by the reader's own request, and FlashNotifications needs the
 * database row to exist *before* the response renders so it can be shown on screen and
 * filed as already read. A queued notification would arrive after the page had gone.
 */
arch('poll notifications are queued, and the two request-time ones are not')
    ->expect('App\Notifications\PollNotification')
    ->toImplement('Illuminate\Contracts\Queue\ShouldQueue');

arch('request-time notifications stay unqueued so they can be flashed')
    ->expect([
        'App\Notifications\AchievementUnlockedNotification',
        'App\Notifications\DailyRewardClaimedNotification',
    ])
    ->not->toImplement('Illuminate\Contracts\Queue\ShouldQueue');

arch('domain exceptions share one base class')
    ->expect('App\Exceptions')
    ->toExtend('App\Exceptions\DomainRuleException')
    ->ignoring('App\Exceptions\DomainRuleException');

arch('data objects are immutable')
    ->expect('App\Data')
    ->toBeFinal()
    ->toBeReadonly();

arch('only the results query may compute option totals')
    ->expect('App\Scoring\ScorerFactory')
    ->toOnlyBeUsedIn([
        'App\Queries\Polls\PollResultsQuery',
        'App\Providers',
    ]);

arch('the results query is reached only from the results controllers and the winning-option award')
    ->expect('App\Queries\Polls\PollResultsQuery')
    ->toOnlyBeUsedIn([
        'App\Http\Controllers\Polls\PollResultController',
        'App\Http\Controllers\Polls\PollResultExportController',
        'App\Http\Controllers\Public\PublicResultController',
        // Crediting the winning suggestion needs to know which option won. The
        // query refuses to compute totals for an unpublished poll at all, so this
        // consumer cannot see a result early even by mistake.
        'App\Actions\Points\AwardWinningOptionPoints',
    ]);

arch('lifecycle status changes go through the transition action alone')
    ->expect('App\Actions\Polls\TransitionPoll')
    ->toOnlyBeUsedIn([
        'App\Actions\Polls\ReconcilePollStatus',
        'App\Http\Controllers\Polls\PollTransitionController',
    ]);

/*
 * What may be voted on is a different question from what the poll has on record,
 * and `$poll->options()` answers the second one.
 *
 * The files below decide the first: which options a ballot may name, which the
 * scorers see, and which the ballot screen offers. An `options()` call in any of
 * them would put an option nobody approved onto a ballot — silently, and only on
 * polls that moderate, so no ordinary test would notice.
 */
it('asks for approved options alone wherever a vote is decided', function () {
    $offenders = [];

    $paths = [
        app_path('Queries/Polls/PollResultsQuery.php'),
        app_path('Http/Controllers/Public/BallotController.php'),
        app_path('Actions/Points/AwardOptionAcceptedPoints.php'),
    ];

    foreach (Finder::create()->files()->in([app_path('Actions/Ballots'), app_path('Http/Requests/Ballots')])->name('*.php') as $file) {
        $paths[] = $file->getRealPath();
    }

    foreach ($paths as $path) {
        if (str_contains((string) file_get_contents($path), '->options()')) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBe([]);
});

/*
 * The eager-load alias `hasEnoughOptionsToVote()` reads appears in one place, so a
 * caller cannot load a count under a name that method does not consult and believe
 * it has avoided a query — or, far worse, load the unfiltered `options_count` and
 * have it answered with.
 */
it('names the approved-options count in one place only', function () {
    $offenders = [];

    $files = Finder::create()->files()->in(app_path())->name('*.php')
        ->notName('Poll.php');

    foreach ($files as $file) {
        if (preg_match('/approvedOptions as approved_options_count/', $file->getContents()) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

arch('the phase resolver is the single source of truth for time-driven phases')
    ->expect('App\Support\PollPhaseResolver')
    ->toOnlyBeUsedIn([
        'App\Actions\Polls\ReconcilePollStatus',
        // A schedule an owner has just rewritten describes a phase the same way a
        // schedule the clock has caught up with does, so the answer comes from the
        // same place rather than from a second reading of the rules.
        'App\Actions\Polls\RealignPollWithSchedule',
        'App\Support\PollUpdateAnalyser',
        // Deadline labels, not phase decisions: these two ask only which moment
        // comes next so they can name a date.
        'App\Support\PollCardPresenter',
        'App\Notifications\PollUpdatedNotification',
    ]);

/*
 * Destroying a poll is not a thing any caller may reach for.
 *
 * SoftDeletes puts `forceDelete()` and `forceDestroy()` on the model, and both
 * issue a bare `DELETE FROM polls` that leans on cascade ordering across sibling
 * child tables — which is unspecified, and which the RESTRICT constraints from
 * ballot rows to options turn into a foreign-key error for any poll that ever took
 * a vote. PurgePoll exists to walk that graph in the one order that works, and it
 * is the only place either method may appear.
 */
it('destroys a poll from PurgePoll alone', function () {
    $offenders = [];

    $files = Finder::create()
        ->files()
        ->in(app_path())
        ->name('*.php')
        ->notName('PurgePoll.php');

    foreach ($files as $file) {
        if (preg_match('/->forceDelete\(|::forceDestroy\(/', $file->getContents()) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

arch('archiving and restoring a poll go through their own actions alone')
    ->expect([
        'App\Actions\Polls\ArchivePoll',
        'App\Actions\Polls\RestorePoll',
        'App\Actions\Polls\PurgePoll',
    ])
    ->toOnlyBeUsedIn([
        'App\Http\Controllers\Polls\PollController',
    ]);

/*
 * A poll's stored status is written in exactly two places, and they divide the
 * problem between them: TransitionPoll moves a poll forward and guarantees it
 * never goes back, and RealignPollWithSchedule is the deliberate exception, for
 * the one case where an owner has moved a deadline into the future and is asking
 * for the phase it governs to return.
 */
arch('a poll is only ever rewound to an earlier phase from the one action that may')
    ->expect('App\Actions\Polls\RealignPollWithSchedule')
    ->toOnlyBeUsedIn([
        'App\Actions\Polls\UpdatePoll',
    ]);

/*
|--------------------------------------------------------------------------
| Points
|--------------------------------------------------------------------------
*/

arch('controllers never write to the points ledger')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'App\Models\PointTransaction',
        'App\Actions\Points\AwardPoints',
        'App\Actions\Points\ReversePointTransaction',
    ]);

arch('views and models never write to the points ledger either')
    ->expect(['App\Models', 'App\Http\Requests', 'App\Policies'])
    ->not->toUse([
        'App\Actions\Points\AwardPoints',
        'App\Actions\Points\ReversePointTransaction',
    ]);

arch('the ledger is reached only from the points layer, its queries and its factory')
    ->expect('App\Models\PointTransaction')
    ->toOnlyBeUsedIn([
        'App\Actions\Points',
        'App\Queries\Points',
        'App\Queries\Rankings\RankingQuery',
        'App\Models\User',
        'App\Console\Commands',
        'Database\Factories\PointTransactionFactory',
        // Both hold a reference to the transaction that paid for them, so an award
        // can be traced in either direction.
        'App\Models\UserAchievement',
        'App\Models\DailyRewardClaim',
    ]);

arch('every points rule goes through the award action')
    ->expect('App\Actions\Points\AwardPoints')
    ->toOnlyBeUsedIn([
        'App\Actions\Points',
        'App\Console\Commands',
        // Achievements and daily rewards award through the same action rather than
        // touching the ledger themselves, which is exactly what this rule is for.
        'App\Actions\Achievements',
        'App\Actions\DailyRewards',
    ]);

/*
|--------------------------------------------------------------------------
| Participation requires an account
|--------------------------------------------------------------------------
*/

arch('no guest participation machinery survives')
    ->expect('App')
    ->not->toUse([
        // Deleted with the account requirement. Named here so reintroducing any
        // of them fails a test rather than quietly reopening anonymous voting.
        'App\Support\GuestTokenStore',
        'App\Http\Controllers\Public\ParticipantController',
        'App\Http\Requests\Participants\JoinPollRequest',
    ]);

arch('nothing outside the console command schedules itself')
    ->expect('Illuminate\Support\Facades\Schedule')
    ->not->toBeUsed();

/*
|--------------------------------------------------------------------------
| Achievements, notifications and daily rewards
|--------------------------------------------------------------------------
*/

/*
 * Achievement rules live in the achievement layer, not in controllers.
 *
 * A controller that decided when something unlocked would be a second place the rules
 * lived, reachable only over HTTP and untestable without a request. So the controllers
 * may read progress and nothing else.
 */
arch('controllers never decide when an achievement unlocks')
    ->expect([
        'App\Actions\Achievements\UnlockAchievement',
        'App\Actions\Achievements\UpdateAchievementProgress',
        'App\Actions\Achievements\EvaluateUserAchievements',
    ])
    ->not->toBeUsedIn('App\Http\Controllers');

/*
 * No controller mutates points, directly or through the balance column. Awards happen
 * in the points layer, which is where the caps, the idempotency keys and the ledger
 * entries are.
 */
arch('controllers never award points themselves')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'App\Actions\Points\AwardPoints',
        'App\Models\PointTransaction',
    ]);

/*
 * Claiming a daily reward is a domain operation, so it must be usable without a
 * request: the command line, a test and a future scheduler all reach the same code.
 */
arch('daily reward logic does not depend on HTTP')
    ->expect(['App\DailyRewards', 'App\Actions\DailyRewards'])
    ->not->toUse([
        'Illuminate\Http\Request',
        'Illuminate\Support\Facades\Request',
        'App\Http\Controllers',
    ]);

/*
 * Definitions are data. They know about categories and translation keys, and nothing
 * about the web layer or the database — which is what keeps "an achievement" reviewable
 * as a diff rather than as behaviour.
 */
arch('achievement definitions depend on nothing but themselves')
    ->expect('App\Achievements')
    ->not->toUse([
        'App\Http\Controllers',
        'Illuminate\Http\Request',
        'Illuminate\Database\Eloquent\Model',
    ]);

/*
 * Administrators configure nothing executable. There is no eval, no callable stored in
 * a column, and no dynamic dispatch from a database value anywhere in the achievement
 * layer — the brief is explicit that unlock logic must not be writable into the
 * database, and the way to guarantee that is for there to be nothing to write.
 */
arch('no achievement logic can be executed from stored data')
    ->expect(['App\Achievements', 'App\Actions\Achievements'])
    ->not->toUse(['eval', 'call_user_func', 'call_user_func_array', 'unserialize']);

/*
 * Refreshing re-reads state through the lifecycle the rest of the application uses. A
 * fragment controller with its own transition logic would drift from the middleware
 * and start reporting a different status from the page it belongs to.
 */
arch('refresh fragments do not reimplement the poll lifecycle')
    ->expect('App\Http\Controllers\Polls\PollFragmentController')
    ->not->toUse([
        'App\Actions\Polls\TransitionPoll',
        'App\Support\PollLifecycle',
    ]);

/*
 * Refreshing is explicit and manual. Nothing in the application broadcasts, opens a
 * socket or pushes an event — reintroducing any of it fails here rather than quietly
 * turning the manual controls into decoration.
 */
arch('nothing broadcasts or pushes')
    ->expect('App')
    ->not->toUse([
        'Illuminate\Broadcasting\Channel',
        'Illuminate\Broadcasting\PrivateChannel',
        'Illuminate\Broadcasting\PresenceChannel',
        'Illuminate\Contracts\Broadcasting\ShouldBroadcast',
        'Illuminate\Contracts\Broadcasting\ShouldBroadcastNow',
        'Illuminate\Support\Facades\Broadcast',
    ]);

/*
 * Notifications store data, not markup. A stored notification is rendered by
 * NotificationPresenter at read time, so a payload containing HTML would both bypass
 * translation and put unescaped markup into the interface.
 */
arch('notifications do not render their own markup')
    ->expect('App\Notifications')
    ->not->toUse([
        'Illuminate\Support\Facades\View',
        'Illuminate\Support\HtmlString',
    ]);

/*
 * The application declares no version of itself. Releases are identified by date, so a
 * `VERSION` constant or a `version` config key would immediately become a second,
 * competing answer to "which release is this?" — and the one likeliest to go stale.
 */
test('the application declares no version of itself', function () {
    $offenders = [];

    $files = Finder::create()
        ->files()
        ->in([app_path(), config_path()])
        ->name('*.php');

    foreach ($files as $file) {
        $contents = $file->getContents();

        if (preg_match('/\b(const|public|protected|private)\s+(APP_)?VERSION\b/i', $contents) === 1) {
            $offenders[] = $file->getRelativePathname();
        }

        if (preg_match("/'(app_)?version'\s*=>/i", $contents) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBeEmpty();
});

/*
 * Alpine binds `$el` to the element carrying the expression being evaluated, not to the
 * component it belongs to. A method reached from `x-on:click` on a descendant therefore
 * sees the button, so a lookup rooted at `$el` searches inside that button and matches
 * nothing: the handler runs, the query comes back empty, and the interaction silently
 * does nothing. That is how the ranking ballot lost its reorder controls, how the
 * approval counter stopped counting and how the refresh regions began fetching
 * `undefined` — none of which raises an error anywhere.
 *
 * `$root` is always the component, so components reach into their own markup with that.
 * `$el` inside a Blade expression is a different thing and stays allowed: there, the
 * element the expression sits on is precisely what is meant.
 */
test('Alpine components reach into their own markup through $root, never $el', function () {
    expect(file_get_contents(resource_path('js/app.js')))->not->toContain('this.$el');
});

arch()->preset()->php();

arch()->preset()->security()->ignoring(['md5', 'sha1']);
