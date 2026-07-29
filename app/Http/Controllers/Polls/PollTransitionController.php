<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\TransitionPoll;
use App\Enums\PollTransition;
use App\Models\Poll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PollTransitionController
{
    /**
     * The transition arrives as a route-bound enum, so an unknown action is a
     * 404 before any authorization or domain code runs.
     */
    public function store(
        Request $request,
        Poll $poll,
        PollTransition $transition,
        TransitionPoll $transitions,
    ): RedirectResponse {
        Gate::authorize('transition', $poll);

        $transitions->handle($poll, $transition, $request->user());

        return back()->with('status', __('polls.transitions.'.$transition->value.'.done'));
    }
}
