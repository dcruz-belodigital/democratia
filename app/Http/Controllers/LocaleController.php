<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Events\UserProfileUpdated;
use App\Support\LocaleResolver;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LocaleController
{
    public function __construct(
        private readonly LocaleResolver $locales,
        private readonly SafeRedirect $redirect,
    ) {}

    /**
     * Persists the chosen locale on the account for authenticated users and in
     * both the session and a long-lived cookie for guests.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($this->locales->codes())],
        ]);

        $locale = $validated['locale'];

        $user = $request->user();

        if ($user !== null) {
            $user->update(['locale' => $locale]);

            // Choosing a language can be the last thing a profile was missing.
            UserProfileUpdated::dispatch($user);
        }

        $request->session()->put(LocaleResolver::SESSION_KEY, $locale);
        $this->locales->apply($locale);

        return redirect()
            ->to($this->redirect->previous($request))
            ->with('status', __('app.language.updated'))
            ->withCookie(Cookie::make(
                name: (string) config('democratia.locale_cookie.name'),
                value: $locale,
                minutes: (int) config('democratia.locale_cookie.lifetime_minutes'),
                httpOnly: true,
                sameSite: 'lax',
            ));
    }
}
