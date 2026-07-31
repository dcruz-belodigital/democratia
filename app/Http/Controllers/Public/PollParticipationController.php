<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Poll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The "take part" entry point, and the reason a visitor who signs in from a poll
 * page lands back on that poll rather than on their dashboard.
 *
 * It exists because the destination depends on the phase, which the sign-in flow
 * cannot know. Sitting behind `auth`, a visitor following it is redirected to the
 * sign-in page with this URL remembered; once they have an account the same URL
 * is replayed and forwards them to whatever the poll currently needs from them.
 */
class PollParticipationController
{
    public function __invoke(Poll $poll): RedirectResponse|View
    {
        Gate::authorize('participate', $poll);

        if ($poll->acceptsVotesAt()) {
            return redirect()->route('poll.ballot.create', $poll);
        }

        return redirect()->route('poll.show', $poll);
    }
}
