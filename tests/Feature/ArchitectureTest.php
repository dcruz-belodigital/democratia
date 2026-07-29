<?php

declare(strict_types=1);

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
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Query\Builder'])
    ->ignoring('App\Http\Controllers\Polls\PollController');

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

arch('notifications are notifications and are all queued')
    ->expect('App\Notifications')
    ->toExtend('Illuminate\Notifications\Notification')
    ->toImplement('Illuminate\Contracts\Queue\ShouldQueue');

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

arch('the results query is reached only from the results controllers')
    ->expect('App\Queries\Polls\PollResultsQuery')
    ->toOnlyBeUsedIn([
        'App\Http\Controllers\Polls\PollResultController',
        'App\Http\Controllers\Polls\PollResultExportController',
        'App\Http\Controllers\Public\PublicResultController',
    ]);

arch('lifecycle status changes go through the transition action alone')
    ->expect('App\Actions\Polls\TransitionPoll')
    ->toOnlyBeUsedIn([
        'App\Actions\Polls\ReconcilePollStatus',
        'App\Http\Controllers\Polls\PollTransitionController',
    ]);

arch('the phase resolver is the single source of truth for time-driven phases')
    ->expect('App\Support\PollPhaseResolver')
    ->toOnlyBeUsedIn([
        'App\Actions\Polls\ReconcilePollStatus',
        'App\Support\PollCardPresenter',
    ]);

arch('nothing outside the console command schedules itself')
    ->expect('Illuminate\Support\Facades\Schedule')
    ->not->toBeUsed();

arch()->preset()->php();

arch()->preset()->security()->ignoring(['md5', 'sha1']);
