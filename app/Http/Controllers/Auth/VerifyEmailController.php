<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard')->with('status', __('auth.verify_email.already_verified'));
        }

        $request->fulfill();

        return redirect()->route('dashboard')->with('status', __('auth.verify_email.verified', [
            'app' => config('app.name'),
        ]));
    }
}
