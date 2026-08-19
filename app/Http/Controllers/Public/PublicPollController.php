<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Poll;
use App\Support\ParticipantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The participant-facing page for a poll, reached through its link or from the
 * public directory.
 *
 * This page is readable without an account: a visitor sees the poll, its phase,
 * its deadlines, its options where the phase allows, and its published results.
 * Every action on it — contributing an option, voting — lives behind `auth`, and
 * the `can*` flags below tell the view which of them to offer rather than deciding
 * anything themselves. Private polls resolve here too, but the policy reports
 * them as missing to anyone who was not invited.
 */
class PublicPollController
{
    public function show(Request $request, Poll $poll, ParticipantContext $participants): View
    {
        Gate::authorize('view', $poll);

        $participant = $participants->current($request->user(), $poll);

        return view('public.poll', [
            'poll' => $poll,
            'participant' => $participant,
            'ballot' => $participant?->ballot()->first(),
            // Approved options, plus this reader's own whatever became of them. The
            // fragment below must ask the identical question — it *is* this page,
            // refreshed — so both go through the same scope.
            'options' => $poll->options()->visibleTo($participant)->with('submittedByUser:id,name')->get(),
            'canSubmitOption' => Gate::allows('submitOption', $poll),
            'canVote' => Gate::allows('submitBallot', $poll),
            'canSeeResults' => Gate::allows('viewResults', $poll),
            'mayParticipate' => Gate::allows('participate', $poll),
        ]);
    }
}
