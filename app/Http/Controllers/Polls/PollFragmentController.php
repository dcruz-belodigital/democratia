<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Models\Poll;
use App\Queries\Polls\PollParticipationSummary;
use App\Support\ParticipantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Re-renders one block of a poll page, for the manual refresh controls.
 *
 * These are the same partials the full pages include, given the same view data by
 * the same gates. That is the entire design: a fragment cannot show more than the
 * page it came from, because it *is* the page it came from.
 *
 * Three things are worth stating explicitly.
 *
 * **Lifecycle.** Every route here carries `poll.current`, so the poll's phase is
 * reconciled before the controller runs — by the same action the scheduler uses.
 * No transition logic is duplicated, and repeating a refresh cannot repeat a
 * transition, because `TransitionPoll` is idempotent.
 *
 * **Method.** These are GETs. Reconciliation can write, but it writes on *any*
 * request that loads a poll, refresh or not, and only when the clock has genuinely
 * moved past a boundary. A refresh therefore does nothing an ordinary page view
 * would not, and marking it POST would imply the reader is changing something.
 *
 * **Secrecy.** Nothing here computes a total. The results fragment reports whether
 * results are *available* and links to them; the totals themselves stay behind
 * PollResultsQuery, which refuses to run for an unpublished poll.
 */
class PollFragmentController
{
    /**
     * The status block: phase, deadline, and the single action it implies.
     */
    public function status(Request $request, Poll $poll, ParticipantContext $participants): View
    {
        Gate::authorize('view', $poll);

        $participant = $participants->current($request->user(), $poll);

        return view('polls.fragments.status', [
            'poll' => $poll,
            'participant' => $participant,
            'ballot' => $participant?->ballot()->first(),
            // Re-evaluated on every refresh, so an action can never outlive the
            // state that allowed it.
            'canVote' => Gate::allows('submitBallot', $poll),
            'canSubmitOption' => Gate::allows('submitOption', $poll),
            'canSeeResults' => Gate::allows('viewResults', $poll),
        ]);
    }

    /**
     * The options list as a participant sees it.
     */
    public function options(Request $request, Poll $poll, ParticipantContext $participants): View
    {
        Gate::authorize('view', $poll);

        $participant = $participants->current($request->user(), $poll);

        return view('polls.fragments.options', [
            'poll' => $poll,
            'participant' => $participant,
            // The same question the page asks — see PublicPollController::show. A
            // fragment that showed more or less than the page it replaces would add
            // or remove rows on refresh.
            'options' => $poll->options()->visibleTo($participant)->with('submittedByUser:id,name')->get(),
            'canSubmitOption' => Gate::allows('submitOption', $poll),
        ]);
    }

    /**
     * Participation counts, for the owner's management page.
     *
     * Behind `viewParticipation`, which is owner-or-admin: turnout is not secret,
     * but it is not public either.
     */
    public function participation(Poll $poll, PollParticipationSummary $summary): View
    {
        Gate::authorize('viewParticipation', $poll);

        return view('polls.fragments.participation', [
            'poll' => $poll,
            'summary' => $summary->for($poll),
        ]);
    }
}
