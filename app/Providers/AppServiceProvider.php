<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\ParticipantContext;
use App\Support\RegionAwareMessageSelector;
use App\Support\SafeRedirect;
use App\Support\ThemeResolver;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SafeRedirect::class, fn (): SafeRedirect => new SafeRedirect(url('/')));

        // Memoises the current participant for the duration of one request.
        $this->app->scoped(ParticipantContext::class);
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        Lang::setSelector(new RegionAwareMessageSelector);

        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $this->registerRateLimiters();
        $this->localizeAuthenticationMail();
        $this->shareLayoutData();
    }

    /**
     * Data every shell needs.
     *
     * The theme is provided by a view composer rather than middleware so error
     * pages — which render outside the HTTP middleware stack — still choose the
     * right palette before the first byte of HTML.
     */
    private function shareLayoutData(): void
    {
        View::composer([
            'components.layouts.app',
            'components.layouts.auth',
            'components.preferences.theme',
            'components.visitor-preferences-menu',
            'profile.edit',
        ], function (ViewContract $view): void {
            $view->with('themePreference', $this->app->make(ThemeResolver::class)->resolve(request()));
        });

        View::composer('components.site-header', function (ViewContract $view): void {
            $view->with('unreadNotificationCount', Auth::user()?->unreadNotifications()->count() ?? 0);
        });
    }

    /**
     * Every entry point a stranger can reach is throttled. Authenticated write
     * actions are throttled per user so one account cannot exhaust another's.
     */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(20)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('email:'.(string) $request->input('email')),
        ]);

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinute(3)->by('email:'.(string) $request->input('email')),
        ]);

        // Participation requires an account, so both limits key on the account.
        // The IP fallback remains for the unauthenticated case the router should
        // never reach, so a misconfigured route fails closed rather than open.
        RateLimiter::for('option-submission', fn (Request $request) => $request->user()
            ? Limit::perMinute(20)->by('user:'.$request->user()->getKey())
            : Limit::perMinute(5)->by('ip:'.$request->ip()));

        RateLimiter::for('ballot-submission', fn (Request $request) => $request->user()
            ? Limit::perMinute(20)->by('user:'.$request->user()->getKey())
            : Limit::perMinute(5)->by('ip:'.$request->ip()));

        RateLimiter::for('user-search', fn (Request $request) => Limit::perMinute(30)
            ->by('user:'.$request->user()?->getKey()));

        // Refresh fragments are cheap but each may reconcile a poll's phase, so they
        // are bounded. Generous enough that a person clicking refresh never notices.
        RateLimiter::for('poll-refresh', fn (Request $request) => $request->user()
            ? Limit::perMinute(60)->by('user:'.$request->user()->getKey())
            : Limit::perMinute(30)->by('ip:'.$request->ip()));

        // Claiming is once per day by construction; the limiter exists to stop a
        // replayed request storm reaching the database at all.
        RateLimiter::for('daily-reward', fn (Request $request) => Limit::perMinute(10)
            ->by('user:'.$request->user()?->getKey()));
    }

    /**
     * The framework's built-in verification and reset mails are branded and
     * translated here so they follow the recipient's preferred locale.
     */
    private function localizeAuthenticationMail(): void
    {
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject(__('emails.verify_email.subject', ['app' => config('app.name')]))
            ->greeting(__('emails.greeting', ['name' => $notifiable->name]))
            ->line(__('emails.verify_email.line'))
            ->action(__('emails.verify_email.action'), $url)
            ->line(__('emails.verify_email.footer'))
            ->salutation(__('emails.salutation', ['app' => config('app.name')])));

        ResetPassword::toMailUsing(fn (object $notifiable, string $token): MailMessage => (new MailMessage)
            ->subject(__('emails.reset_password.subject', ['app' => config('app.name')]))
            ->greeting(__('emails.greeting', ['name' => $notifiable->name]))
            ->line(__('emails.reset_password.line'))
            ->action(__('emails.reset_password.action'), route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]))
            ->line(__('emails.reset_password.expiry', [
                'count' => config('auth.passwords.users.expire'),
            ]))
            ->line(__('emails.reset_password.footer'))
            ->salutation(__('emails.salutation', ['app' => config('app.name')])));
    }
}
