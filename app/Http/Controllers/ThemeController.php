<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ThemePreference;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class ThemeController
{
    public function __construct(private readonly SafeRedirect $redirect) {}

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme' => ['required', Rule::enum(ThemePreference::class)],
        ]);

        $theme = ThemePreference::from($validated['theme']);

        $request->user()?->update(['theme' => $theme]);

        return redirect()
            ->to($this->redirect->previous($request))
            ->with('status', __('app.theme.updated'))
            ->withCookie(Cookie::make(
                name: (string) config('democratia.theme_cookie.name'),
                value: $theme->value,
                minutes: (int) config('democratia.theme_cookie.lifetime_minutes'),
                httpOnly: true,
                sameSite: 'lax',
            ));
    }
}
