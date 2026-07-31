<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Poll;
use Illuminate\View\View;

/**
 * The home page.
 *
 * It no longer redirects signed-in visitors to their dashboard. A home page that
 * bounces half its readers cannot be linked to, cannot explain the product to
 * somebody who already has an account, and made "what is this?" unanswerable
 * without signing out first. Signed-in readers get the same page with their own
 * next steps, and the dashboard is one item away in the navigation.
 */
class LandingController
{
    public function __invoke(): View
    {
        return view('landing', [
            // A count, not a list: enough to show the directory is worth opening,
            // cheap enough to run on every visit.
            'publicPollCount' => Poll::query()->publiclyListed()->count(),
        ]);
    }
}
