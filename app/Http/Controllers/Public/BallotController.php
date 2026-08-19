<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Ballots\SubmitApprovalBallot;
use App\Actions\Ballots\SubmitRankingBallot;
use App\Http\Requests\Ballots\StoreBallotRequest;
use App\Models\Poll;
use App\Models\User;
use App\Support\ParticipantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Casting and reviewing a ballot. Every route reaching this controller sits
 * behind `auth`, so `$request->user()` is never null here: an unauthenticated
 * visitor is sent to the sign-in page with this URL remembered as their intent.
 */
class BallotController
{
    public function create(Request $request, Poll $poll, ParticipantContext $context): View|RedirectResponse
    {
        Gate::authorize('submitBallot', $poll);

        // Opening the ballot is the moment someone joins a poll. There is no
        // separate "join" step any more: the account already identifies them.
        $participant = $context->resolve($this->user($request), $poll);

        $ballot = $participant->ballot()->with(['preferences', 'selections'])->first();

        if ($ballot !== null && ! $poll->allow_ballot_edits) {
            return redirect()->route('poll.receipt', $poll);
        }

        return view('public.vote', [
            'poll' => $poll,
            'participant' => $participant,
            // The submitter is eager-loaded because the ballot credits options
            // to their contributor; without it every option costs a query.
            'options' => $poll->approvedOptions()->with('submittedByUser:id,name')->get(),
            'existingRanks' => $ballot?->preferences
                ->mapWithKeys(fn ($preference): array => [(int) $preference->poll_option_id => (int) $preference->rank])
                ->all() ?? [],
            'existingSelections' => $ballot?->selections
                ->map(fn ($selection): int => (int) $selection->poll_option_id)
                ->all() ?? [],
            'isEdit' => $ballot !== null,
        ]);
    }

    public function store(
        StoreBallotRequest $request,
        Poll $poll,
        SubmitRankingBallot $submitRanking,
        SubmitApprovalBallot $submitApproval,
        ParticipantContext $context,
    ): RedirectResponse {
        $user = $this->user($request);
        $participant = $context->resolve($user, $poll);

        $wasEdit = $participant->ballot()->exists();

        $poll->voting_method->isRanking()
            ? $submitRanking->handle($poll, $participant, $request->toRankingInput(), $user)
            : $submitApproval->handle($poll, $participant, $request->toApprovalInput(), $user);

        return redirect()
            ->route('poll.receipt', $poll)
            ->with('status', $wasEdit ? __('ballots.updated') : __('ballots.submitted'));
    }

    /**
     * The receipt confirms a ballot was recorded and shows it back to its owner.
     * It deliberately contains no aggregate data of any kind.
     */
    public function receipt(Request $request, Poll $poll, ParticipantContext $context): View|RedirectResponse
    {
        Gate::authorize('participate', $poll);

        $participant = $context->current($this->user($request), $poll);
        $ballot = $participant?->ballot()->with(['preferences.pollOption', 'selections.pollOption'])->first();

        if ($ballot === null) {
            return redirect()->route('poll.show', $poll);
        }

        return view('public.receipt', [
            'poll' => $poll,
            'participant' => $participant,
            'ballot' => $ballot,
            'canSeeResults' => Gate::allows('viewResults', $poll),
        ]);
    }

    /**
     * The signed-in account. Guaranteed by the `auth` middleware on every route
     * that reaches this controller; stated explicitly so the types agree.
     */
    private function user(Request $request): User
    {
        return $request->user() ?? abort(401);
    }
}
