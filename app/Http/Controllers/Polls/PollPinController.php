<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\TogglePollPin;
use App\Models\Poll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Pinning a poll to the top of your own collection.
 *
 * A POST, because it writes. One endpoint that toggles rather than a pin and an unpin,
 * because the control is a toggle and splitting it would mean the client deciding which
 * verb to send from state it may have read a moment ago.
 *
 * Authorised with the ordinary `view` policy. Pinning reveals nothing and grants
 * nothing — it reorders one person's own list — so the question is simply whether they
 * are allowed to see the poll at all. Without this check somebody could pin a private
 * poll they cannot open and learn of its existence from their own dashboard.
 */
class PollPinController
{
    public function __invoke(Request $request, Poll $poll, TogglePollPin $toggle): RedirectResponse
    {
        Gate::authorize('view', $poll);

        $pinned = $toggle->handle($request->user(), $poll);

        return back()->with('status', __($pinned ? 'polls.pin.pinned' : 'polls.pin.unpinned', [
            'title' => $poll->title,
        ]));
    }
}
