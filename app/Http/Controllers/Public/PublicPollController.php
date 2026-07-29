<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Poll;
use App\Support\ParticipantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The participant-facing page for a poll, reached through its unguessable link.
 * Private polls resolve here too, but the policy admits only invited people.
 */
class PublicPollController
{
    public function show(Request $request, Poll $poll, ParticipantContext $participants): View
    {
        Gate::authorize('view', $poll);

        $participant = $participants->current($request, $poll);

        return view('public.poll', [
            'poll' => $poll,
            'participant' => $participant,
            'ballot' => $participant?->ballot()->first(),
            'options' => $poll->options()->with('submittedByUser:id,name')->get(),
            'canSubmitOption' => Gate::allows('submitOption', $poll),
            'canVote' => Gate::allows('submitBallot', $poll),
            'canSeeResults' => Gate::allows('viewResults', $poll),
            'mayParticipate' => Gate::allows('participate', $poll),
        ]);
    }
}
