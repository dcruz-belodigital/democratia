<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ThemePreference;
use App\Models\User;
use App\Support\LocaleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc,strict', 'max:255', Rule::unique(User::class)->ignore($user->getKey())],
        ]);

        $user->fill($validated);

        // A new address is unconfirmed again, which re-gates poll creation.
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', __('auth.profile.details_saved'));
    }

    public function updatePreferences(Request $request, LocaleResolver $locales): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($locales->codes())],
            'theme' => ['required', Rule::enum(ThemePreference::class)],
        ]);

        $request->user()->update($validated);
        $request->session()->put(LocaleResolver::SESSION_KEY, $validated['locale']);
        $locales->apply($validated['locale']);

        return back()->with('status', __('auth.profile.preferences_saved'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return back()->with('status', __('auth.profile.password_saved'));
    }
}
