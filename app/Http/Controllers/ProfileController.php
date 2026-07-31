<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CollectionViewMode;
use App\Events\UserProfileUpdated;
use App\Models\User;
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

        UserProfileUpdated::dispatch($user);

        return back()->with('status', __('auth.profile.details_saved'));
    }

    /**
     * Language and theme are changed by their own dedicated endpoints, which the
     * account menu and this page both post to, so this handles only what is left:
     * the preferences with no menu control of their own.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'poll_view_mode' => ['required', Rule::enum(CollectionViewMode::class)],
        ]);

        $request->user()->update($validated);

        return back()->with('status', __('profile.preferences.saved'));
    }

    /**
     * Leaving the public leaderboard hides the row from everybody else. It does
     * not touch the ledger: the points are still earned, still counted, and still
     * visible to their owner — see the rankings page.
     */
    public function updatePrivacy(Request $request): RedirectResponse
    {
        $request->user()->update([
            'show_in_rankings' => $request->boolean('show_in_rankings'),
        ]);

        return back()->with('status', __('profile.privacy.saved'));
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
