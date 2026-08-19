<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\PlatformController;
use App\Http\Controllers\Admin\PollController as AdminPollController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\DailyRewardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Polls\PollController;
use App\Http\Controllers\Polls\PollFragmentController;
use App\Http\Controllers\Polls\PollInvitationController;
use App\Http\Controllers\Polls\PollOptionController;
use App\Http\Controllers\Polls\PollOptionReviewController;
use App\Http\Controllers\Polls\PollPinController;
use App\Http\Controllers\Polls\PollPublicIdController;
use App\Http\Controllers\Polls\PollResultController;
use App\Http\Controllers\Polls\PollResultExportController;
use App\Http\Controllers\Polls\PollTransitionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\BallotController;
use App\Http\Controllers\Public\ParticipantOptionController;
use App\Http\Controllers\Public\PollParticipationController;
use App\Http\Controllers\Public\PublicPollController;
use App\Http\Controllers\Public\PublicPollDirectoryController;
use App\Http\Controllers\Public\PublicResultController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\RewardsController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\UserSearchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', LandingController::class)->name('home');

/*
| The public poll directory
|--------------------------------------------------------------------------
| Readable without an account, and stateless: filters, sorting, layout and page
| all live in the query string, so any view of it can be linked and shared.
|
| Only polls their owner marked discoverable appear here. `/polls` is the exact
| match; a single poll is `/polls/{public_id}` further down and is unaffected.
*/

Route::get('/polls', PublicPollDirectoryController::class)->name('polls.public.index');

/*
| The public leaderboard
|--------------------------------------------------------------------------
| Public because a points system nobody can inspect is not a transparent one. It
| shows display names and totals only; accounts that opted out never appear, and
| no email address is ever rendered. See App\Queries\Rankings\RankingQuery.
*/

Route::get('/rankings', RankingController::class)->name('rankings.index');

// Locale and theme are available to everyone, including guests mid-poll.
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::post('/theme', [ThemeController::class, 'update'])->name('theme.update');

/*
| Documentation and changelog
|--------------------------------------------------------------------------
| Both are authored as markdown files under resources/markdown and rendered by
| the same view, so the two pages stay identical in structure and styling.
| Neither is gated: documentation is no use behind a login.
*/

Route::get('/docs', [DocumentationController::class, 'index'])->name('docs.index');
Route::get('/docs/{page}', [DocumentationController::class, 'show'])->name('docs.show');

Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog.index');
Route::get('/changelog/{page}', [ChangelogController::class, 'show'])->name('changelog.show');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

/*
|--------------------------------------------------------------------------
| Authenticated application
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');

    /*
    | Points, the daily reward, streak history and the achievement tree are one page.
    | `achievements.index` is kept as a redirect rather than removed: it is linked from
    | the documentation and from earlier notifications, and those links should still
    | land on the achievements, which are now a section of this page.
    */
    Route::get('/rewards', RewardsController::class)->name('rewards.index');
    Route::get('/achievements', fn () => redirect(route('rewards.index').'#achievements'))
        ->name('achievements.index');

    Route::post('/daily-reward', [DailyRewardController::class, 'store'])
        ->middleware('throttle:daily-reward')
        ->name('daily-reward.store');

    /*
    | Notifications
    |----------------------------------------------------------------------
    | Reading is a GET; every state change is a POST or DELETE with a CSRF token.
    | Each write scopes to the signed-in account, so one person cannot touch
    | another's — see NotificationController.
    */
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read.one');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
        ->name('notifications.destroy');

    Route::get('/account', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/account', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/account/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences.update');
    Route::put('/account/privacy', [ProfileController::class, 'updatePrivacy'])->name('profile.privacy.update');
    Route::put('/account/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
|
| The `admin` middleware is a coarse first gate; every controller behind it also
| runs its own policy check, so omitting either one still fails safe.
|
*/

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', PlatformController::class)->name('index');

    Route::get('/polls', [AdminPollController::class, 'index'])->name('polls.index');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role.update');
    Route::post('/users/{user}/verify', [AdminUserController::class, 'verifyEmail'])->name('users.verify');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
});

/*
|--------------------------------------------------------------------------
| Poll management (owner facing)
|--------------------------------------------------------------------------
|
| Owner routes bind polls by primary key and never expose a secret in the URL:
| access is decided by the session plus a policy check on every action.
|
*/

Route::middleware(['auth', 'verified'])->prefix('dashboard')->group(function (): void {
    Route::get('/people/search', UserSearchController::class)
        ->middleware('throttle:user-search')
        ->name('users.search');

    /*
    | `polls.index` was the owner-facing poll list before the dashboard became a
    | single filtered collection. It is kept as a redirect rather than removed so
    | existing links and bookmarks still land somewhere sensible, and it carries
    | the query string across because the filter names are unchanged.
    */
    Route::get('/polls', fn (Request $request) => redirect()
        ->route('dashboard', $request->query()))->name('polls.index');

    /*
    | Pinning is a per-account preference, so it lives outside the `poll.current` group:
    | it does not read the poll's phase and has no reason to reconcile it.
    */
    Route::post('/polls/{poll}/pin', PollPinController::class)->name('polls.pin');

    /*
    |--------------------------------------------------------------------------
    | Archived polls
    |--------------------------------------------------------------------------
    |
    | Both bind a poll the default scope hides, so both opt in with `withTrashed()`.
    | Both also sit outside `poll.current`: an archived poll's clock has stopped, so
    | reconciling one would be a write to a row that is supposed to be inert.
    |
    | Archiving itself is *not* here. It stays inside `poll.current`, because
    | "only a finished poll may be archived" has to be true of the poll's status at
    | the moment of the click, not of a status read some minutes earlier.
    |
    */
    Route::post('/polls/{poll}/restore', [PollController::class, 'restore'])
        ->withTrashed()
        ->name('polls.restore');

    Route::delete('/polls/{poll}/purge', [PollController::class, 'purge'])
        ->withTrashed()
        ->name('polls.purge');

    Route::get('/polls/create', [PollController::class, 'create'])->name('polls.create');
    Route::post('/polls', [PollController::class, 'store'])->name('polls.store');

    Route::middleware('poll.current')->group(function (): void {
        Route::get('/polls/{poll}', [PollController::class, 'show'])->withTrashed()->name('polls.show');
        Route::get('/polls/{poll}/edit', [PollController::class, 'edit'])->name('polls.edit');
        Route::put('/polls/{poll}', [PollController::class, 'update'])->name('polls.update');
        Route::delete('/polls/{poll}', [PollController::class, 'archive'])->name('polls.archive');

        Route::post('/polls/{poll}/transitions/{transition}', [PollTransitionController::class, 'store'])
            ->name('polls.transitions.store');

        Route::post('/polls/{poll}/public-id', [PollPublicIdController::class, 'update'])
            ->name('polls.public-id.update');

        Route::get('/polls/{poll}/options', [PollOptionController::class, 'index'])->name('polls.options.index');
        Route::post('/polls/{poll}/options', [PollOptionController::class, 'store'])
            ->middleware('throttle:option-submission')
            ->name('polls.options.store');
        Route::put('/polls/{poll}/options/{option}', [PollOptionController::class, 'update'])
            ->scopeBindings()
            ->name('polls.options.update');
        Route::delete('/polls/{poll}/options/{option}', [PollOptionController::class, 'destroy'])
            ->scopeBindings()
            ->name('polls.options.destroy');
        Route::post('/polls/{poll}/options/order', [PollOptionController::class, 'reorder'])
            ->name('polls.options.reorder');

        /*
        | Deciding whether a suggestion joins the poll. Scoped like the other option
        | routes so an id from another poll cannot be reviewed through this one, and
        | inside `poll.current` so the phase the policy reads is the phase the poll
        | is actually in — an approval a second after voting opened must be refused.
        */
        Route::post('/polls/{poll}/options/{option}/approve', [PollOptionReviewController::class, 'approve'])
            ->scopeBindings()
            ->name('polls.options.approve');
        Route::post('/polls/{poll}/options/{option}/reject', [PollOptionReviewController::class, 'reject'])
            ->scopeBindings()
            ->name('polls.options.reject');

        Route::get('/polls/{poll}/invitations', [PollInvitationController::class, 'index'])
            ->name('polls.invitations.index');
        Route::post('/polls/{poll}/invitations', [PollInvitationController::class, 'store'])
            ->name('polls.invitations.store');
        Route::delete('/polls/{poll}/invitations/{invitation}', [PollInvitationController::class, 'destroy'])
            ->scopeBindings()
            ->name('polls.invitations.destroy');

        Route::get('/polls/{poll}/results', [PollResultController::class, 'show'])->name('polls.results.show');
        Route::get('/polls/{poll}/results/export', PollResultExportController::class)->name('polls.results.export');
    });
});

/*
|--------------------------------------------------------------------------
| A single poll
|--------------------------------------------------------------------------
|
| Every route here binds the poll by its unguessable public identifier. Public
| polls admit anybody holding the link; private polls resolve to the same URLs
| but the policy reports "not found" to anyone who was not invited.
|
| The split below is the access model expressed as routing. Reading a poll and
| its published results is open, so those two routes carry no auth middleware and
| are safe to share, link and index. Every action that changes something is in
| the second group behind `auth` and `verified`, which is also what gives a
| visitor the redirect-to-sign-in with their destination remembered: Laravel
| stores the intended URL, so they land back on the ballot they came for.
|
*/

Route::prefix('polls/{poll:public_id}')->middleware('poll.current')->scopeBindings()->group(function (): void {
    Route::get('/', [PublicPollController::class, 'show'])->name('poll.show');
    Route::get('/results', [PublicResultController::class, 'show'])->name('poll.results');

    /*
    | Refresh fragments
    |----------------------------------------------------------------------
    | The manual refresh controls re-fetch these. They render the same partials
    | the full pages include, behind the same gates, so a fragment can never show
    | more than the page it came from.
    |
    | GET is correct even though `poll.current` may write: reconciling a due phase
    | transition happens on any request that loads a poll, and only when the clock
    | has moved past a boundary. Throttled because they are cheap to request and
    | each one can trigger that reconciliation.
    */
    Route::middleware('throttle:poll-refresh')->group(function (): void {
        Route::get('/fragments/status', [PollFragmentController::class, 'status'])
            ->name('poll.fragments.status');
        Route::get('/fragments/options', [PollFragmentController::class, 'options'])
            ->name('poll.fragments.options');
        Route::get('/fragments/participation', [PollFragmentController::class, 'participation'])
            ->name('poll.fragments.participation');
    });

    Route::middleware(['auth', 'verified'])->group(function (): void {
        Route::get('/participate', PollParticipationController::class)->name('poll.participate');

        Route::post('/options', [ParticipantOptionController::class, 'store'])
            ->middleware('throttle:option-submission')
            ->name('poll.options.store');
        Route::get('/options/{option}/edit', [ParticipantOptionController::class, 'edit'])->name('poll.options.edit');
        Route::put('/options/{option}', [ParticipantOptionController::class, 'update'])
            ->middleware('throttle:option-submission')
            ->name('poll.options.update');
        Route::delete('/options/{option}', [ParticipantOptionController::class, 'destroy'])->name('poll.options.destroy');

        Route::get('/vote', [BallotController::class, 'create'])->name('poll.ballot.create');
        Route::post('/vote', [BallotController::class, 'store'])
            ->middleware('throttle:ballot-submission')
            ->name('poll.ballot.store');

        Route::get('/receipt', [BallotController::class, 'receipt'])->name('poll.receipt');
    });
});
